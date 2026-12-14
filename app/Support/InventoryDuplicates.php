<?php

namespace App\Support;

use App\Models\Inventory;
use App\Support\Import\SurveyNormalizer;

/**
 * หาสินทรัพย์ที่น่าจะซ้ำกัน (2.14.0) — Serial / MAC ตรงกัน
 * จัดเป็นกลุ่ม (ตรงกันต่อกันเป็นทอด ๆ = กลุ่มเดียว) ให้คนตรวจทีละกลุ่ม · ระบบไม่ลบหรือรวมเอง
 *
 * 2.14.2: ไม่ใช้เลขครุภัณฑ์จับกลุ่มแล้ว (บนข้อมูลจริงเป็นเลขชุดจัดซื้อ 1 เลขใช้ร่วมกันได้หลายร้อยเครื่อง)
 *         + ผลการตรวจต่อกลุ่มตามหลักที่ตกลงกับพี่ (14 ธ.ค. 69) — ตรงกับชีตหลักฐานประชุม
 */
class InventoryDuplicates
{
    public const SAME = 'same';
    public const CHECK = 'check';
    public const DIFF = 'diff';

    public const VERDICTS = [
        self::SAME => 'ซ้ำจริง (เครื่องเดียวกัน)',
        self::CHECK => 'ต้องตรวจที่ตัวเครื่อง',
        self::DIFF => 'คนละเครื่อง (ข้อมูลกรอกผิด)',
    ];

    /** สเปกที่ใช้เทียบ: key => ป้ายชื่อ (ไม่นับช่องว่าง, "-" และ "อื่นๆ") */
    public const SPEC_FIELDS = [
        'type' => 'ประเภทสินทรัพย์',
        'brand' => 'ยี่ห้อ',
        'inv_model' => 'รุ่น',
        'inv_cpu' => 'CPU',
        'inv_cpu_clock' => 'ความเร็ว CPU (GHz)',
        'inv_ram' => 'RAM',
        'inv_ram_speed' => 'ความจุ RAM (GB)',
        'inv_storage_type' => 'ประเภทหน่วยความจำ',
        'inv_storage_size' => 'ขนาดหน่วยความจำ (GB)',
        'inv_os_version' => 'เวอร์ชัน OS',
    ];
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
        // 2.14.3: ตัดอักษรที่ไม่ใช่ A-Z/0-9 ก่อน — บนข้อมูลจริงมีวรรณยุกต์ไทยติดหน้า ("๊UDV…") และหมายเหตุต่อท้าย ("… (เครื่องสำรอง)")
        $k = SurveyNormalizer::serialKey(preg_replace('/[^A-Za-z0-9]+/', '', (string) $v));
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
            ->with(['type', 'brand'])
            ->leftJoin('department', 'department.id', '=', 'inventory.rec_organize')
            ->get(['inventory.id', 'inventory.inv_name', 'inventory.inv_type', 'inventory.inv_type_other', 'inventory.inv_brand', 'inventory.inv_model',
                'inventory.inv_cpu', 'inventory.inv_cpu_clock', 'inventory.inv_ram', 'inventory.inv_ram_speed', 'inventory.inv_storage_type',
                'inventory.inv_storage_size', 'inventory.inv_os_version', 'inventory.inv_status', 'inventory.inv_serial_number',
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
            $groups[] = ['members' => $members, 'shared' => $shared] + self::verdict($members);
        }
        // ซ้ำจริงขึ้นก่อน → ต้องตรวจ → คนละเครื่อง · ในกลุ่มเดียวกันเรียงตามจำนวนเครื่องมากไปน้อย
        $order = array_flip(array_keys(self::VERDICTS));
        usort($groups, fn ($a, $b) => [$order[$a['verdict']], count($b['members']), $a['members'][0]->id]
            <=> [$order[$b['verdict']], count($a['members']), $b['members'][0]->id]);

        return $groups;
    }

    /** ค่าสเปกของเครื่องสำหรับแสดงผล (ตาม SPEC_FIELDS) */
    public static function specValue($m, string $field): string
    {
        return trim((string) match ($field) {
            'type' => $m->type_label,
            'brand' => optional($m->brand)->brand_name,
            default => $m->{$field},
        });
    }

    /** ค่าที่ใช้เทียบ (null = ไม่นับ) — ตัวเล็ก ตัดช่องว่าง/ขีด, ตัวเลขเทียบเป็นค่า (3.0 = 3) */
    public static function specKey($m, string $field): ?string
    {
        $v = self::specValue($m, $field);
        // ไม่นับเฉพาะค่าว่าง "-" และ "อื่นๆ" ตรงตัว — "อื่นๆ: Desktop" ถือเป็นค่าหนึ่ง (ตรงกับหลักในชีตหลักฐานประชุม)
        if ($v === '' || $v === '-' || $v === 'อื่นๆ') {
            return null;
        }
        $k = preg_replace('/[\s\-_]+/u', '', mb_strtolower($v));
        if ($k === '') {
            return null;
        }

        return is_numeric($k) ? rtrim(rtrim(number_format((float) $k, 3, '.', ''), '0'), '.') : $k;
    }

    /**
     * ผลการตรวจของกลุ่ม — เทียบทีละคู่:
     *  1) Serial ตรงกัน: สเปกต่างไม่เกิน 1 ช่อง → เครื่องเดียวกัน, มากกว่านั้น → ต้องตรวจ
     *  2) มี Serial ทั้งคู่แต่ไม่ตรงกัน → คนละเครื่อง
     *  3) สเปกต่างตั้งแต่ 2 ช่อง → คนละเครื่อง
     *  4) สเปกเทียบได้ ≥ 5 ช่องและตรงกันทุกช่อง → เครื่องเดียวกัน · นอกนั้น → ต้องตรวจ
     * กลุ่ม: มีคู่ไหนเครื่องเดียวกัน → ซ้ำจริง · ทุกคู่คนละเครื่อง → คนละเครื่อง · นอกนั้น → ต้องตรวจ
     *
     * @return array{verdict: string, reason: string, diffFields: string[]}
     */
    public static function verdict(array $members): array
    {
        $pairs = [];
        $n = count($members);
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $pairs[] = self::pairVerdict($members[$i], $members[$j]);
            }
        }
        $diffFields = [];
        foreach (array_keys(self::SPEC_FIELDS) as $f) {
            $vals = array_unique(array_filter(array_map(fn ($m) => self::specKey($m, $f), $members), fn ($v) => $v !== null));
            if (count($vals) > 1) {
                $diffFields[] = $f;
            }
        }
        $same = array_values(array_filter($pairs, fn ($p) => $p[0] === self::SAME));
        if ($same) {
            return ['verdict' => self::SAME, 'reason' => $same[0][1], 'diffFields' => $diffFields];
        }
        if (count(array_filter($pairs, fn ($p) => $p[0] === self::DIFF)) === count($pairs)) {
            return ['verdict' => self::DIFF, 'reason' => $pairs[0][1], 'diffFields' => $diffFields];
        }
        $check = array_values(array_filter($pairs, fn ($p) => $p[0] === self::CHECK));

        return ['verdict' => self::CHECK, 'reason' => $check[0][1], 'diffFields' => $diffFields];
    }

    /** @return array{0: string, 1: string} [ผล, เหตุผลสั้น ๆ] */
    private static function pairVerdict($a, $b): array
    {
        $compared = 0;
        $diff = 0;
        foreach (array_keys(self::SPEC_FIELDS) as $f) {
            $x = self::specKey($a, $f);
            $y = self::specKey($b, $f);
            if ($x === null || $y === null) {
                continue;
            }
            $compared++;
            $diff += $x !== $y ? 1 : 0;
        }
        $sa = self::serialKey($a->inv_serial_number);
        $sb = self::serialKey($b->inv_serial_number);

        if ($sa && $sa === $sb) {
            return $diff <= 1
                ? [self::SAME, 'Serial ตรงกัน และสเปกต่างกัน ' . ($diff ? '1 ช่อง' : 'ไม่มีเลย') . ' → น่าจะเป็นเครื่องเดียวกันที่บันทึกซ้ำ']
                : [self::CHECK, "Serial ตรงกัน แต่สเปกต่างกัน {$diff} ช่อง → อาจกรอก Serial ผิด ต้องดูที่ตัวเครื่อง"];
        }
        if ($sa && $sb) {
            return [self::DIFF, 'Serial ไม่ตรงกัน → คนละเครื่อง ค่าที่ซ้ำน่าจะกรอกผิด'];
        }
        if ($diff >= 2) {
            return [self::DIFF, "สเปกต่างกัน {$diff} ช่อง → คนละเครื่อง ค่าที่ซ้ำน่าจะกรอกผิด"];
        }
        if ($compared >= 5 && $diff === 0) {
            return [self::SAME, "สเปกตรงกันทุกช่องที่เทียบได้ ({$compared} ช่อง) → น่าจะเป็นเครื่องเดียวกันที่บันทึกซ้ำ"];
        }

        return [self::CHECK, "ข้อมูลไม่พอตัดสิน (เทียบสเปกได้ {$compared} ช่อง ต่างกัน {$diff}) → ต้องดูที่ตัวเครื่อง"];
    }
}
