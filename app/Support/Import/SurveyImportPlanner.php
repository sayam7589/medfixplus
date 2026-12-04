<?php

namespace App\Support\Import;

use App\Models\Department;
use App\Models\Inventory;
use App\Models\Inventory_brand;
use App\Models\Inventory_type;
use App\Models\Project;
use App\Support\InventoryTypeCatalog;
use Illuminate\Support\Facades\DB;

/**
 * วางแผนนำเข้าไฟล์สำรวจ: จับคู่กับบัญชีสินทรัพย์เดิม (Serial → MAC → ชื่อเครื่อง) แล้วแยกเป็น อัปเดต / เพิ่มใหม่ / ข้าม
 * ไม่ลบของเดิม — ของเดิมที่ไม่อยู่ในไฟล์แค่รายงานจำนวน
 */
class SurveyImportPlanner
{
    public const NO_PROJECT = 'ไม่ระบุโครงการ (นำเข้าจากไฟล์สำรวจ)';

    /**
     * @param  array<int, array>  $rows     จาก SurveyNormalizer (คีย์ = เลขแถว Excel)
     * @param  array<string, ?int>  $unitMap  ชื่อหน่วยในไฟล์ => department.id (null = ยังไม่จับคู่)
     */
    public function plan(array $rows, array $unitMap): array
    {
        $existing = Inventory::get(['id', 'inv_type', 'inv_serial_number', 'inv_mac_address', 'inv_name', 'rec_organize']);
        $idx = ['serial' => [], 'mac' => [], 'name' => []];
        foreach ($existing as $inv) {
            if ($k = SurveyNormalizer::serialKey($inv->inv_serial_number)) {
                $idx['serial'][$k][] = $inv->id;
            }
            foreach (SurveyNormalizer::macs($inv->inv_mac_address) as $m) {
                $idx['mac'][$m][] = $inv->id;
            }
            if ($k = SurveyNormalizer::nameKey($inv->inv_name)) {
                $idx['name'][$k][] = $inv->id;
            }
        }

        // คีย์ที่ซ้ำกันเองในไฟล์ใช้จับคู่ไม่ได้
        $dup = ['serial' => [], 'mac' => [], 'name' => []];
        foreach ($rows as $r) {
            if ($r['keys']['serial']) {
                $dup['serial'][$r['keys']['serial']] = ($dup['serial'][$r['keys']['serial']] ?? 0) + 1;
            }
            foreach ($r['keys']['macs'] as $m) {
                $dup['mac'][$m] = ($dup['mac'][$m] ?? 0) + 1;
            }
            if ($r['keys']['name']) {
                $dup['name'][$r['keys']['name']] = ($dup['name'][$r['keys']['name']] ?? 0) + 1;
            }
        }

        $typeIds = Inventory_type::where('is_active', true)->get(['id', 'type_name'])
            ->mapWithKeys(fn ($t) => [InventoryTypeCatalog::normalizeName($t->type_name) => $t->id])->all();
        $otherTypeId = $typeIds[InventoryTypeCatalog::normalizeName(InventoryTypeCatalog::OTHER_TYPE)];
        $existingTypes = $existing->pluck('inv_type', 'id');
        $activeNonOther = Inventory_type::where('is_active', true)->where('id', '!=', $otherTypeId)->pluck('id')->flip();

        $brands = Inventory_brand::get(['id', 'brand_name'])->mapWithKeys(fn ($b) => [mb_strtolower(trim($b->brand_name)) => $b->id])->all();
        $projects = Project::get(['id', 'project_name'])->mapWithKeys(fn ($p) => [self::projectKey($p->project_name) => $p->id])->all();

        $claimed = [];
        $plan = ['update' => [], 'create' => [], 'skip' => []];
        $newBrands = [];
        $newProjects = [];
        $warnings = [];
        $unitCounts = [];

        foreach ($rows as $rowNo => $r) {
            $unit = $r['unit'] ?? '(ไม่ระบุหน่วย)';
            $unitCounts[$unit] = ($unitCounts[$unit] ?? 0) + 1;
            foreach ($r['warnings'] as $w) {
                $warnings[preg_replace('/\s*\(.*\)$/u', '', $w)][] = $rowNo;
            }

            [$matchId, $matchedBy, $why] = $this->match($r['keys'], $idx, $dup, $claimed);
            if ($why !== null) {
                $plan['skip'][] = ['row' => $rowNo, 'name' => $r['fields']['inv_name'] ?? null, 'reason' => $why];
                continue;
            }

            $type = InventoryTypeCatalog::resolve($r['type_raw'], $r['fields']['inv_cpu'] ?? null, $r['fields']['inv_model'] ?? null, $typeIds);
            $brandKey = mb_strtolower($r['brand']);
            if (!isset($brands[$brandKey])) {
                $newBrands[$brandKey] = $r['brand'];
            }
            $projectName = $r['project'] ?? self::NO_PROJECT;
            if (!isset($projects[self::projectKey($projectName)])) {
                $newProjects[self::projectKey($projectName)] = $projectName;
            }

            $item = [
                'row' => $rowNo,
                'fields' => $r['fields'] + ['inv_type' => $type['id'], 'inv_type_other' => $type['other']],
                'brand' => $brandKey,
                'project' => self::projectKey($projectName),
                'type_reason' => $type['reason'],
            ];

            if ($matchId !== null) {
                $claimed[$matchId] = $rowNo;
                // ไฟล์บอกได้แค่ "อื่นๆ" แต่ของเดิมจัดประเภทไว้แล้ว → คงประเภทเดิม
                if ($type['id'] === $otherTypeId && isset($activeNonOther[$existingTypes[$matchId]])) {
                    unset($item['fields']['inv_type'], $item['fields']['inv_type_other']);
                }
                $plan['update'][] = $item + ['id' => $matchId, 'by' => $matchedBy];
            } else {
                $depId = $unitMap[$unit] ?? null;
                if (!$depId) {
                    $plan['skip'][] = ['row' => $rowNo, 'name' => $r['fields']['inv_name'] ?? null, 'reason' => "ยังไม่ได้จับคู่หน่วย \"{$unit}\""];
                    continue;
                }
                $item['fields']['rec_organize'] = (string) $depId;
                $plan['create'][] = $item;
            }
        }

        $matchedIds = array_keys($claimed);
        $notInFile = $existing->whereNotIn('id', $matchedIds)->count();

        return [
            'rows' => count($rows),
            'update' => $plan['update'],
            'create' => $plan['create'],
            'skip' => $plan['skip'],
            'not_in_file' => $notInFile,
            'new_brands' => array_values($newBrands),
            'new_projects' => array_values($newProjects),
            'warnings' => array_map(fn ($rowsOf) => ['count' => count($rowsOf), 'rows' => array_slice($rowsOf, 0, 15)], $warnings),
            'units' => $unitCounts,
        ];
    }

    /**
     * @return array{0:?int, 1:?string, 2:?string} [id ที่จับคู่ได้, จับคู่ด้วย, เหตุผลที่ต้องข้าม]
     */
    private function match(array $keys, array $idx, array $dup, array $claimed): array
    {
        $tries = [];
        if ($keys['serial'] && ($dup['serial'][$keys['serial']] ?? 0) === 1) {
            $tries['Serial'] = $idx['serial'][$keys['serial']] ?? [];
        }
        $uniqueMacs = array_filter($keys['macs'], fn ($m) => ($dup['mac'][$m] ?? 0) === 1);
        if ($uniqueMacs) {
            $macIds = [];
            foreach ($uniqueMacs as $m) {
                $macIds = array_merge($macIds, $idx['mac'][$m] ?? []);
            }
            $tries['MAC'] = array_values(array_unique($macIds));
        }
        if ($keys['name'] && ($dup['name'][$keys['name']] ?? 0) === 1) {
            $tries['ชื่อเครื่อง'] = $idx['name'][$keys['name']] ?? [];
        }

        if (!$tries) {
            // ไม่มีคีย์ที่ใช้ได้เลย ถ้าเพิ่มใหม่ จะนำเข้าซ้ำทุกครั้งที่อัปโหลดไฟล์
            return [null, null, ($keys['serial'] || $keys['macs'] || $keys['name'])
                ? 'Serial / MAC / ชื่อเครื่อง ซ้ำกับแถวอื่นในไฟล์ทั้งหมด จับคู่ไม่ได้'
                : 'ไม่มี Serial / MAC / ชื่อเครื่อง ให้จับคู่ — เพิ่มเองในหน้าเพิ่มบัญชีสินทรัพย์'];
        }

        foreach ($tries as $by => $ids) {
            if (count($ids) === 1) {
                $id = $ids[0];
                if (isset($claimed[$id])) {
                    return [null, null, "ตรงกับรายการเดิม #{$id} ซึ่งแถว {$claimed[$id]} จับคู่ไปแล้ว"];
                }

                return [$id, $by, null];
            }
            if (count($ids) > 1) {
                return [null, null, "{$by} ตรงกับรายการเดิมมากกว่า 1 รายการ (#" . implode(', #', array_slice($ids, 0, 5)) . ')'];
            }
        }

        return [null, null, null]; // ไม่พบในระบบ → เพิ่มใหม่
    }

    public static function projectKey(?string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $name)));
    }

    /** เดาหน่วยในระบบจากชื่อหน่วยในไฟล์ — ให้ superadmin ตรวจ/เปลี่ยนในหน้าตัวอย่าง */
    public static function guessUnits(array $unitNames): array
    {
        $deps = Department::get(['id', 'grom', 'gong', 'fay', 'panag', 'short_name']);
        $norm = fn (?string $s) => str_replace(['โรงพยาบาล', 'พอ.', 'ทอ.', ' ', '.'], ['รพ', '', '', '', ''], (string) $s);
        $map = [];
        foreach ($unitNames as $unit) {
            $u = $norm($unit);
            $map[$unit] = null;
            if ($u === '') {
                continue;
            }
            // 1) ตรงกับ กอง — เลือกแถวระดับกอง (ไม่มีฝ่าย/แผนก) ก่อน
            $hit = $deps->filter(fn ($d) => $norm($d->gong) === $u)
                ->sortBy(fn ($d) => [($d->fay || $d->panag) ? 1 : 0, $d->id])->first();
            // 2) ตรงกับ แผนก / ฝ่าย / ชื่อย่อ
            $hit ??= $deps->first(fn ($d) => in_array($u, [$norm($d->panag), $norm($d->fay), $norm($d->short_name)], true));
            // 3) ชื่อหนึ่งอยู่ในอีกชื่อ (ระดับกอง)
            $hit ??= $deps->filter(fn ($d) => $norm($d->gong) !== '' && (str_contains($norm($d->gong), $u) || str_contains($u, $norm($d->gong))))
                ->sortBy(fn ($d) => [($d->fay || $d->panag) ? 1 : 0, $d->id])->first();
            $map[$unit] = $hit?->id;
        }

        return $map;
    }

    /** ลงข้อมูลตามแผน (ทั้งหมดในทรานแซกชันเดียว) */
    public function apply(array $plan): array
    {
        return DB::transaction(function () use ($plan) {
            $brandIds = Inventory_brand::get(['id', 'brand_name'])->mapWithKeys(fn ($b) => [mb_strtolower(trim($b->brand_name)) => $b->id])->all();
            foreach ($plan['new_brands'] as $name) {
                $brandIds[mb_strtolower($name)] ??= Inventory_brand::create(['brand_name' => $name])->id;
            }
            $projectIds = Project::get(['id', 'project_name'])->mapWithKeys(fn ($p) => [self::projectKey($p->project_name) => $p->id])->all();
            foreach ($plan['new_projects'] as $name) {
                $projectIds[self::projectKey($name)] ??= Project::create([
                    'project_name' => $name, 'project_detail' => 'สร้างอัตโนมัติจากการนำเข้าไฟล์สำรวจคอมพิวเตอร์',
                ])->id;
            }

            $updated = 0;
            foreach ($plan['update'] as $item) {
                $fields = $item['fields'] + ['inv_brand' => $brandIds[$item['brand']], 'project_id' => $projectIds[$item['project']]];
                if ($item['project'] === self::projectKey(self::NO_PROJECT)) {
                    unset($fields['project_id']); // ไฟล์ไม่บอกโครงการ → คงของเดิม
                }
                unset($fields['inv_detail']); // หมายเหตุในไฟล์ ("เครื่องราชการ") ไม่ทับรายละเอียดเดิม
                $updated += Inventory::whereKey($item['id'])->update($fields + ['updated_at' => now()]);
            }

            $created = 0;
            foreach ($plan['create'] as $item) {
                Inventory::create($item['fields'] + ['inv_brand' => $brandIds[$item['brand']], 'project_id' => $projectIds[$item['project']]]);
                $created++;
            }

            return ['updated' => $updated, 'created' => $created, 'brands' => count($plan['new_brands']), 'projects' => count($plan['new_projects'])];
        });
    }
}
