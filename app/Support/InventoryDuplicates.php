<?php

namespace App\Support;

use App\Models\Inventory;
use App\Support\Import\SurveyNormalizer;

/**
 * หาสินทรัพย์ที่น่าจะซ้ำกัน (2.14.0) — Serial / MAC / เลขครุภัณฑ์ ตรงกัน
 * จัดเป็นกลุ่ม (ตรงกันต่อกันเป็นทอด ๆ = กลุ่มเดียว) ให้คนตรวจทีละกลุ่ม · ระบบไม่ลบหรือรวมเอง
 */
class InventoryDuplicates
{
    /** MAC ที่หลายเครื่องมีเหมือนกันโดยธรรมชาติ (อะแดปเตอร์เสมือน/ค่าว่าง) — ไม่ใช้จับคู่ */
    public const GENERIC_MACS = [
        '00-00-00-00-00-00', 'FF-FF-FF-FF-FF-FF', '02-50-41-00-00-01', '02-00-4C-4F-4F-50',
        '00-50-56-C0-00-01', '00-50-56-C0-00-08', '0A-00-27-00-00-00',
    ];

    /** Serial ที่ไม่ใช่ของจริง (ค่าตั้งต้นจากโรงงาน/คำว่าไม่มี) */
    private const GENERIC_SERIALS = ['TOBEFILLEDBYOEM', 'DEFAULTSTRING', 'SYSTEMSERIALNUMBER', '0123456789', '123456789', 'NONE', 'NULL'];

    public static function isGenericMac(string $mac): bool
    {
        return in_array(strtoupper($mac), self::GENERIC_MACS, true);
    }

    public static function serialKey(?string $v): ?string
    {
        $k = SurveyNormalizer::serialKey($v);
        if ($k === null || !preg_match('/^[A-Z0-9]+$/', $k) || in_array($k, self::GENERIC_SERIALS, true) || preg_match('/^(.)\1+$/', $k)) {
            return null;
        }

        return $k;
    }

    /** @return string[] MAC ที่ใช้จับคู่ได้ (ตัด MAC กลางออก) */
    public static function macs(?string $v): array
    {
        return array_values(array_filter(SurveyNormalizer::macs($v), fn ($m) => !self::isGenericMac($m)));
    }

    public static function rtafKey(?string $v): ?string
    {
        $k = preg_replace('/\D/', '', (string) $v);

        return strlen($k) >= 8 && !preg_match('/^(.)\1+$/', $k) ? $k : null;
    }

    /**
     * @param  int[]|null  $deptIds  ขอบเขตหน่วย (null = ทุกหน่วย)
     * @return array<int, array{members: array, shared: array<int, array{0:string,1:string}>}>
     */
    public static function groups(?array $deptIds = null): array
    {
        $rows = UnitScope::apply(Inventory::query(), 'rec_organize', $deptIds)
            ->with('type')
            ->leftJoin('department', 'department.id', '=', 'inventory.rec_organize')
            ->get(['inventory.id', 'inventory.inv_name', 'inventory.inv_type', 'inventory.inv_type_other', 'inventory.inv_serial_number',
                'inventory.inv_mac_address', 'inventory.inv_rtaf_serial', 'inventory.rec_organize', 'inventory.created_at', 'inventory.updated_at',
                'department.gong', 'department.panag', 'department.short_name']);

        // union-find บนคีย์ที่ตรงกัน
        $parent = [];
        $find = function ($x) use (&$parent, &$find) {
            return $parent[$x] === $x ? $x : ($parent[$x] = $find($parent[$x]));
        };
        $owner = [];
        $keysOf = [];
        foreach ($rows as $r) {
            $parent[$r->id] = $r->id;
            $keys = [];
            if ($s = self::serialKey($r->inv_serial_number)) {
                $keys[] = ['Serial', $s];
            }
            foreach (self::macs($r->inv_mac_address) as $m) {
                $keys[] = ['MAC', $m];
            }
            if ($t = self::rtafKey($r->inv_rtaf_serial)) {
                $keys[] = ['เลขครุภัณฑ์', $t];
            }
            $keysOf[$r->id] = $keys;
            foreach ($keys as [$kind, $value]) {
                $k = $kind . '|' . $value;
                if (isset($owner[$k])) {
                    $a = $find($r->id);
                    $b = $find($owner[$k]);
                    if ($a !== $b) {
                        $parent[$a] = $b;
                    }
                } else {
                    $owner[$k] = $r->id;
                }
            }
        }

        $byRoot = [];
        foreach ($rows as $r) {
            $byRoot[$find($r->id)][] = $r;
        }

        $groups = [];
        foreach ($byRoot as $members) {
            if (count($members) < 2) {
                continue;
            }
            $count = [];
            foreach ($members as $m) {
                foreach (array_unique(array_map(fn ($k) => $k[0] . '|' . $k[1], $keysOf[$m->id])) as $k) {
                    $count[$k] = ($count[$k] ?? 0) + 1;
                }
            }
            $shared = [];
            foreach ($count as $k => $n) {
                if ($n > 1) {
                    $shared[] = explode('|', $k, 2);
                }
            }
            usort($members, fn ($a, $b) => $a->id <=> $b->id);
            $groups[] = ['members' => $members, 'shared' => $shared];
        }
        usort($groups, fn ($a, $b) => [count($b['members']), $a['members'][0]->id] <=> [count($a['members']), $b['members'][0]->id]);

        return $groups;
    }
}
