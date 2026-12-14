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
     * @param  array<string, string>  $projectMap  คีย์โครงการในไฟล์ => 'new' | 'id:<project.id>' | 'as:<คีย์โครงการใหม่อื่น>' (2.13.0)
     * @param  array<string, string>  $brandMap    คีย์ยี่ห้อในไฟล์ => แบบเดียวกัน
     */
    public function plan(array $rows, array $unitMap, array $projectMap = [], array $brandMap = []): array
    {
        $existing = Inventory::get(['id', 'inv_type', 'inv_serial_number', 'inv_mac_address', 'inv_name', 'rec_organize']);
        $idx = ['serial' => [], 'mac' => [], 'name' => []];
        foreach ($existing as $inv) {
            if ($k = SurveyNormalizer::serialKey($inv->inv_serial_number)) {
                $idx['serial'][$k][] = $inv->id;
            }
            foreach (\App\Support\InventoryDuplicates::macs($inv->inv_mac_address) as $m) {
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

        $brands = Inventory_brand::get(['id', 'brand_name'])->mapWithKeys(fn ($b) => [self::brandKey($b->brand_name) => $b->id])->all();
        // ชื่อตามที่เขียนในไฟล์ (แถวแรก) ของทุกยี่ห้อ/โครงการ — ใช้เป็นชื่อตอนสร้างใหม่
        $brandNames = [];
        $projectNames = [];
        foreach ($rows as $r) {
            $brandNames[self::brandKey($r['brand'])] ??= $r['brand'];
            $projectNames[self::projectKey($r['project'] ?? self::NO_PROJECT)] ??= $r['project'] ?? self::NO_PROJECT;
        }
        $projects = Project::get(['id', 'project_name'])->mapWithKeys(fn ($p) => [self::projectKey($p->project_name) => $p->id])->all();

        $brandIdSet = array_flip(array_values($brands));
        $projectIdSet = array_flip(array_values($projects));
        $noProjectKey = self::projectKey(self::NO_PROJECT);

        $claimed = [];
        $plan = ['update' => [], 'create' => [], 'skip' => []];
        $newBrands = [];
        $newProjects = [];
        $brandAlias = [];
        $projectAlias = [];
        $brandFiles = [];   // ยี่ห้อในไฟล์ที่ไม่ตรงกับของในระบบ → ให้จับคู่ในหน้าตัวอย่าง
        $projectFiles = [];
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
            $fileBrandKey = self::brandKey($r['brand']);
            if (!isset($brands[$fileBrandKey])) {
                $brandFiles[$fileBrandKey] ??= ['name' => $r['brand'], 'rows' => 0];
                $brandFiles[$fileBrandKey]['rows']++;
            }
            [$brandKey, $brandId] = self::resolveKey($fileBrandKey, $brands, $brandMap, $brandIdSet);
            if ($brandId !== null) {
                $brandAlias[$brandKey] = $brandId;
            } elseif (!isset($brands[$brandKey])) {
                $newBrands[$brandKey] = $brandKey;
            }

            $projectName = $r['project'] ?? self::NO_PROJECT;
            $fileProjectKey = self::projectKey($projectName);
            if (!isset($projects[$fileProjectKey]) && $fileProjectKey !== $noProjectKey) {
                $projectFiles[$fileProjectKey] ??= ['name' => $projectName, 'rows' => 0];
                $projectFiles[$fileProjectKey]['rows']++;
            }
            [$projectKey, $projectId] = $fileProjectKey === $noProjectKey
                ? [$noProjectKey, null]
                : self::resolveKey($fileProjectKey, $projects, $projectMap, $projectIdSet);
            if ($projectId !== null) {
                $projectAlias[$projectKey] = $projectId;
            } elseif (!isset($projects[$projectKey])) {
                $newProjects[$projectKey] = $projectKey;
            }

            $item = [
                'row' => $rowNo,
                'fields' => $r['fields'] + ['inv_type' => $type['id'], 'inv_type_other' => $type['other']],
                'brand' => $brandKey,
                'project' => $projectKey,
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
            // ชื่อที่ใช้สร้างใหม่ = ชื่อตามที่เขียนในไฟล์ (แถวแรกที่เจอ)
            'new_brands' => array_values(array_map(fn ($k) => $brandNames[$k] ?? $k, $newBrands)),
            'new_projects' => array_values(array_map(fn ($k) => $projectNames[$k] ?? $k, $newProjects)),
            'brand_alias' => $brandAlias,
            'project_alias' => $projectAlias,
            'brand_files' => $brandFiles,
            'project_files' => $projectFiles,
            'warnings' => array_map(fn ($rowsOf) => ['count' => count($rowsOf), 'rows' => array_slice($rowsOf, 0, 15)], $warnings),
            'units' => $unitCounts,
        ];
    }

    /**
     * @return array{0:?int, 1:?string, 2:?string} [id ที่จับคู่ได้, จับคู่ด้วย, เหตุผลที่ต้องข้าม]
     */
    private function match(array $keys, array $idx, array $dup, array $claimed): array
    {
        // 2.14.0: MAC กลางของอะแดปเตอร์เสมือนใช้จับคู่ไม่ได้
        $keys['macs'] = array_values(array_filter($keys['macs'], fn ($m) => !\App\Support\InventoryDuplicates::isGenericMac($m)));
        // 2.14.0: คีย์ที่ซ้ำกันเองในไฟล์ แต่ตรงกับรายการเดิม → ห้ามสร้างใหม่ (เดิมสร้างเพิ่ม ทำให้ซ้ำกับของเดิม)
        $dupHit = [];
        if ($keys['serial'] && ($dup['serial'][$keys['serial']] ?? 0) > 1) {
            $dupHit = array_merge($dupHit, $idx['serial'][$keys['serial']] ?? []);
        }
        foreach ($keys['macs'] as $m) {
            if (($dup['mac'][$m] ?? 0) > 1) {
                $dupHit = array_merge($dupHit, $idx['mac'][$m] ?? []);
            }
        }
        $dupHit = array_values(array_unique($dupHit));
        $dupReason = $dupHit ? 'Serial/MAC ซ้ำกับแถวอื่นในไฟล์ และตรงกับรายการเดิม #' . implode(', #', array_slice($dupHit, 0, 5)) . ' — ตรวจในไฟล์ว่าแถวไหนถูก' : null;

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
            if ($dupReason) {
                return [null, null, $dupReason];
            }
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

        if ($dupReason) {
            return [null, null, $dupReason];
        }

        return [null, null, null]; // ไม่พบในระบบ → เพิ่มใหม่
    }

    public static function projectKey(?string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $name)));
    }

    public static function brandKey(?string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $name)));
    }

    /**
     * ปลายทางของคีย์ในไฟล์ตามที่ผู้ใช้จับคู่ (2.13.0)
     * @return array{0:string, 1:?int} [คีย์ที่ใช้, id ของในระบบที่เลือก (null = ใช้ของที่ชื่อตรง/สร้างใหม่)]
     */
    private static function resolveKey(string $key, array $existing, array $map, array $validIds): array
    {
        $target = (string) ($map[$key] ?? 'new');
        if (str_starts_with($target, 'id:') && isset($validIds[(int) substr($target, 3)])) {
            return [$key, (int) substr($target, 3)];
        }
        if (str_starts_with($target, 'as:')) {
            $to = substr($target, 3);
            $next = (string) ($map[$to] ?? 'new');
            if ($to !== '' && $to !== $key && !str_starts_with($next, 'as:')) {   // รวมได้ชั้นเดียว กันวน
                if (str_starts_with($next, 'id:') && isset($validIds[(int) substr($next, 3)])) {
                    return [$to, (int) substr($next, 3)];
                }

                return [$to, null];
            }
        }

        return [$key, null];
    }

    /** ตัดคำที่ไม่ช่วยแยกโครงการ เพื่อเทียบชื่อสั้น/ยาว */
    private static function projectNorm(string $name): string
    {
        return mb_strtolower(str_replace(['โครงการ', ' ', '.', '(', ')'], '', $name));
    }

    /** ปี (2 หลัก) ที่อยู่ในชื่อ เช่น "ปี 63", "พอ.2562" → [63, 62] */
    private static function projectYears(string $name): array
    {
        preg_match_all('/(?<!\d)(25\d\d|\d{2})(?!\d)/u', $name, $m);

        return array_values(array_unique(array_map(fn ($y) => (int) (strlen($y) === 4 ? substr($y, 2) : $y), $m[1])));
    }

    /**
     * เดาโครงการในระบบให้ชื่อโครงการในไฟล์ที่ไม่ตรงตัว (2.13.0) — ผู้ใช้ตรวจ/เปลี่ยนได้ในหน้าตัวอย่าง
     * 1) ตรงกันเมื่อตัดคำว่า "โครงการ" ช่องว่าง จุด  2) ปีเดียวกัน + คำสำคัญตรงกันมากที่สุด (ต้องมีตัวเดียว)
     * @return array<string, string> คีย์โครงการในไฟล์ => 'id:<id>' | 'new'
     */
    public static function guessProjects(array $names): array
    {
        $existing = Project::get(['id', 'project_name']);
        $byKey = $existing->mapWithKeys(fn ($p) => [self::projectKey($p->project_name) => $p->id])->all();
        $words = ['จัดหาคอมพิวเตอร์' => 2, 'คอมพิวเตอร์' => 1, 'ประสิทธิภาพ' => 1, 'อุปกรณ์ต่อพ่วง' => 1];
        $map = [];
        foreach (array_unique($names) as $name) {
            $key = self::projectKey($name);
            if ($key === '' || $key === self::projectKey(self::NO_PROJECT) || isset($byKey[$key])) {
                continue;
            }
            $map[$key] = 'new';
            $norm = self::projectNorm($name);
            $exact = $existing->first(fn ($p) => self::projectNorm($p->project_name) === $norm);
            if ($exact) {
                $map[$key] = 'id:' . $exact->id;
                continue;
            }
            $years = self::projectYears($name);
            if (count($years) !== 1) {
                continue;
            }
            $scored = $existing->filter(fn ($p) => in_array($years[0], self::projectYears($p->project_name), true))
                ->map(function ($p) use ($name, $words) {
                    $score = 0;
                    foreach ($words as $w => $pt) {
                        if (str_contains($name, $w) && str_contains($p->project_name, $w)) {
                            $score += $pt;
                        }
                    }

                    return ['id' => $p->id, 'score' => $score];
                })->filter(fn ($c) => $c['score'] > 0)->sortByDesc('score')->values();
            if ($scored->isNotEmpty() && ($scored->count() === 1 || $scored[0]['score'] > $scored[1]['score'])) {
                $map[$key] = 'id:' . $scored[0]['id'];
            }
        }

        return $map;
    }

    /** ตัดคำต่อท้ายชื่อบริษัท เพื่อเทียบยี่ห้อ เช่น "Gigabyte Technology" = "Gigabyte" */
    private static function brandNorm(string $name): string
    {
        $n = mb_strtolower($name);
        $n = preg_replace('/\b(technology|technologies|computer|computers|corporation|corp|inc|co\.?,?\s*ltd\.?|ltd\.?)\b/u', '', $n);

        return str_replace([' ', '.', ',', '-'], '', (string) $n);
    }

    /**
     * เดายี่ห้อในระบบให้ยี่ห้อในไฟล์ที่ไม่ตรงตัว (2.13.0): ชื่อตรงกันเมื่อตัดคำต่อท้ายบริษัท → ยี่ห้อเดิม
     * ถ้าไม่มีในระบบแต่ซ้ำกับยี่ห้อใหม่อีกชื่อในไฟล์ → รวมเข้าชื่อที่สั้นกว่า
     * @return array<string, string> คีย์ยี่ห้อในไฟล์ => 'id:<id>' | 'as:<คีย์>' | 'new'
     */
    public static function guessBrands(array $names): array
    {
        $existing = Inventory_brand::get(['id', 'brand_name']);
        $byKey = $existing->mapWithKeys(fn ($b) => [self::brandKey($b->brand_name) => $b->id])->all();
        $byNorm = [];
        foreach ($existing as $b) {
            $byNorm[self::brandNorm($b->brand_name)] ??= $b->id;
        }
        $news = [];
        foreach (array_unique($names) as $name) {
            $key = self::brandKey($name);
            if ($key !== '' && !isset($byKey[$key])) {
                $news[$key] = $name;
            }
        }
        // ชื่อสั้นก่อน → ชื่อยาวที่ตัดคำแล้วซ้ำจะรวมเข้าชื่อสั้น
        uasort($news, fn ($a, $b) => mb_strlen($a) <=> mb_strlen($b));
        $map = [];
        $newByNorm = [];
        foreach ($news as $key => $name) {
            $norm = self::brandNorm($name);
            if ($norm !== '' && isset($byNorm[$norm])) {
                $map[$key] = 'id:' . $byNorm[$norm];
            } elseif ($norm !== '' && isset($newByNorm[$norm])) {
                $map[$key] = 'as:' . $newByNorm[$norm];
            } else {
                $map[$key] = 'new';
                if ($norm !== '') {
                    $newByNorm[$norm] = $key;
                }
            }
        }

        return $map;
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

    /** ค่าตั้งต้นของคอลัมน์ที่ห้ามว่าง แยกตามตาราง (แคชต่อรอบนำเข้า) */
    private array $required = [];

    /**
     * คอลัมน์ที่ฐานข้อมูลจริงบังคับ NOT NULL และไม่มีค่า default (2.9.4)
     * โครงตารางบน production ต่างจาก migration (เช่น inv_model ห้ามว่าง) → อ่านจากฐานข้อมูลจริงทุกครั้ง
     * @return array<string, array{type:string, default:mixed}>
     */
    private function requiredColumns(string $table): array
    {
        if (isset($this->required[$table])) {
            return $this->required[$table];
        }
        if (DB::getDriverName() !== 'mysql') {
            return $this->required[$table] = [];
        }
        $cols = DB::select(
            "SELECT COLUMN_NAME AS name, DATA_TYPE AS type FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND IS_NULLABLE = 'NO'
               AND COLUMN_DEFAULT IS NULL AND EXTRA NOT LIKE '%auto_increment%'",
            [$table]
        );
        $out = [];
        foreach ($cols as $c) {
            $type = strtolower($c->type);
            $out[$c->name] = [
                'type' => $type,
                'default' => match (true) {
                    in_array($type, ['char', 'varchar', 'tinytext', 'text', 'mediumtext', 'longtext', 'enum', 'set'], true) => '',
                    in_array($type, ['tinyint', 'smallint', 'mediumint', 'int', 'integer', 'bigint', 'decimal', 'float', 'double'], true) => 0,
                    default => null, // date/datetime/time — ปล่อยให้ฐานข้อมูลใส่ค่าศูนย์ (ต้องผ่อนโหมด ดู apply)
                },
            ];
        }

        return $this->required[$table] = $out;
    }

    /** เติมค่าว่างที่ฐานข้อมูลยอมรับให้คอลัมน์ที่ห้ามว่างแต่ไฟล์ไม่มีข้อมูล (ไม่แตะคอลัมน์ที่มีค่าแล้ว) */
    private function fillRequired(string $table, array $row): array
    {
        foreach ($this->requiredColumns($table) as $col => $info) {
            if (in_array($col, ['created_at', 'updated_at'], true)) {
                continue;
            }
            if ((!array_key_exists($col, $row) || $row[$col] === null) && $info['default'] !== null) {
                $row[$col] = $info['default'];
            }
        }

        return $row;
    }

    /** มีคอลัมน์วันที่ห้ามว่างที่เติมค่าเองไม่ได้หรือไม่ (ข้อมูลเดิมบน production ใช้ 0000-00-00) */
    private function needsRelaxedDates(): bool
    {
        foreach (['inventory', 'project', 'inventory_brand'] as $t) {
            foreach ($this->requiredColumns($t) as $col => $info) {
                if ($info['default'] === null && !in_array($col, ['created_at', 'updated_at'], true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * ลงข้อมูลตามแผน (ทั้งหมดในทรานแซกชันเดียว — ผิดพลาดตรงไหน ยกเลิกทั้งหมด)
     * 2.9.4: เติมค่าให้คอลัมน์ที่ฐานข้อมูลจริงบังคับห้ามว่าง (เดิม error 1364 inv_model ตอนเพิ่มเครื่องใหม่)
     */
    public function apply(array $plan, bool $dryRun = false): array
    {
        $relax = $this->needsRelaxedDates();
        $mode = $relax ? DB::selectOne('SELECT @@SESSION.sql_mode AS m')->m : null;
        try {
            if ($relax) {
                // เหลือแต่คอลัมน์วันที่ → ผ่อนเฉพาะข้อห้ามวันที่ศูนย์ (ข้อมูลเดิมก็เป็นแบบนี้) แล้วคืนค่าใน finally
                $relaxed = implode(',', array_diff(explode(',', (string) $mode), ['NO_ZERO_DATE', 'NO_ZERO_IN_DATE', 'STRICT_TRANS_TABLES', 'STRICT_ALL_TABLES']));
                DB::statement('SET SESSION sql_mode = ?', [$relaxed]);
            }

            return $this->applyRows($plan, $dryRun);
        } catch (ImportDryRunRollback $done) {
            return $done->result + ['dry_run' => true];
        } finally {
            if ($relax) {
                DB::statement('SET SESSION sql_mode = ?', [$mode]);
            }
        }
    }

    private function applyRows(array $plan, bool $dryRun = false): array
    {
        return DB::transaction(function () use ($plan, $dryRun) {
            $brandIds = Inventory_brand::get(['id', 'brand_name'])->mapWithKeys(fn ($b) => [self::brandKey($b->brand_name) => $b->id])->all();
            foreach ($plan['new_brands'] as $name) {
                $brandIds[self::brandKey($name)] ??= tap((new Inventory_brand())->forceFill($this->fillRequired('inventory_brand', ['brand_name' => $name])))->save()->id;
            }
            // 2.13.0: ยี่ห้อ/โครงการในไฟล์ที่ผู้ใช้จับคู่กับของเดิมในระบบ
            $brandIds = array_replace($brandIds, $plan['brand_alias'] ?? []);
            $projectIds = Project::get(['id', 'project_name'])->mapWithKeys(fn ($p) => [self::projectKey($p->project_name) => $p->id])->all();
            $projectIds = array_replace($projectIds, $plan['project_alias'] ?? []);
            foreach ($plan['new_projects'] as $name) {
                $projectIds[self::projectKey($name)] ??= tap((new Project())->forceFill($this->fillRequired('project', [
                    'project_name' => $name, 'project_detail' => 'สร้างอัตโนมัติจากการนำเข้าไฟล์สำรวจคอมพิวเตอร์',
                ])))->save()->id;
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
                // forceFill: คอลัมน์ที่เติมให้อาจไม่อยู่ใน \$fillable ของโมเดล (ค่ามาจากแผนที่ระบบสร้างเอง ไม่ใช่จากผู้ใช้โดยตรง)
                (new Inventory())->forceFill($this->fillRequired('inventory', $item['fields'] + ['inv_brand' => $brandIds[$item['brand']], 'project_id' => $projectIds[$item['project']]]))->save();
                $created++;
            }

            $result = ['updated' => $updated, 'created' => $created, 'brands' => count($plan['new_brands']), 'projects' => count($plan['new_projects'])];
            if ($dryRun) {
                // ทดลองกับฐานข้อมูลจริงแล้วยกเลิกทั้งหมด (2.9.5) — โยนออกเพื่อให้ทรานแซกชัน rollback
                throw new ImportDryRunRollback($result);
            }

            return $result;
        });
    }
}

/** ใช้ยกเลิกทรานแซกชันตอน "ทดลองนำเข้า" พร้อมส่งผลลัพธ์ออกมา */
class ImportDryRunRollback extends \RuntimeException
{
    public function __construct(public array $result)
    {
        parent::__construct('dry run');
    }
}
