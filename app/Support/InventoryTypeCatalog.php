<?php

namespace App\Support;

/**
 * กลุ่มประเภทสินทรัพย์ + กติกาเดากลุ่มให้ประเภทเดิม (Desktop, Labtop, ...)
 * รายชื่อประเภทจริงอยู่ในตาราง inventory_type (ตั้งค่าโดย migration 2026_12_04_100000)
 */
class InventoryTypeCatalog
{
    public const GROUP_COMM = 1;      // อุปกรณ์สาย สอ. 14 รายการ
    public const GROUP_COMPUTER = 2;  // คอมพิวเตอร์อื่นๆ
    public const GROUP_OTHER = 3;     // อื่นๆ (ระบุ)

    public const GROUP_LABELS = [
        self::GROUP_COMM     => 'อุปกรณ์สาย สอ. 14 รายการ',
        self::GROUP_COMPUTER => 'คอมพิวเตอร์อื่นๆ',
        self::GROUP_OTHER    => 'อื่นๆ',
    ];

    public const OTHER_TYPE = 'อื่นๆ (ระบุ)';

    /** ชื่อย่อสำหรับกราฟ/ที่แคบ (ชื่อเต็มตามเกณฑ์ยังแสดงใน tooltip และฟอร์ม) */
    public const SHORT_NAMES = [
        'เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน' => 'คอมสำนักงาน',
        'เครื่องคอมพิวเตอร์ สำหรับงานประมวลผล แบบที่ 2' => 'คอมประมวลผล แบบ 2',
        'เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับงานสำนักงาน' => 'โน้ตบุ๊กสำนักงาน',
        'คอมพิวเตอร์แท็บเล็ต' => 'แท็บเล็ต',
        'เครื่องพิมพ์ชนิดเลเซอร์/ชนิด LED ขาวดำ ชนิด Network แบบที่ 2' => 'เลเซอร์ขาวดำ Network แบบ 2',
        'เครื่องพิมพ์ Multifunction ชนิดเลเซอร์ หรือชนิด LED ขาวดำ' => 'Multifunction เลเซอร์ขาวดำ',
        'เครื่องพิมพ์แบบฉีดหมึกพร้อมติดตั้งถังหมึกพิมพ์ (Ink Tank Printer)' => 'Ink Tank',
        'สแกนเนอร์ สำหรับงานเก็บเอกสารระดับศูนย์บริการ แบบที่ 2' => 'สแกนเนอร์ แบบ 2',
        'เครื่องมัลติมีเดียโปรเจคเตอร์' => 'โปรเจคเตอร์',
        'จอรับภาพ ชนิดมอเตอร์ไฟฟ้า' => 'จอรับภาพมอเตอร์',
        'โทรทัศน์ แอล อี ดี (LED TV)' => 'LED TV',
        'กล้องบันทึกภาพวิดีทัศน์ แบบ Digital' => 'กล้องวิดีทัศน์',
        'ชุดเครื่องขยายเสียงสำหรับโต๊ะประชุม' => 'เครื่องเสียงห้องประชุม',
        'ชุดเครื่องขยายเสียงสำหรับห้องบรรยาย' => 'เครื่องเสียงห้องบรรยาย',
        'เครื่องคอมพิวเตอร์แม่ข่าย แบบที่ 1' => 'Server แบบ 1',
        'เครื่องคอมพิวเตอร์แม่ข่าย แบบที่ 2' => 'Server แบบ 2',
        'เครื่องคอมพิวเตอร์แม่ข่าย แบบที่ 3' => 'Server แบบ 3',
        'เครื่องคอมพิวเตอร์ สำหรับงานประมวลผล แบบที่ 1' => 'คอมประมวลผล แบบ 1',
        'เครื่องคอมพิวเตอร์ All In One สำหรับงานสำนักงาน' => 'AIO สำนักงาน',
        'เครื่องคอมพิวเตอร์ All In One สำหรับงานประมวลผล' => 'AIO ประมวลผล',
        'เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับงานประมวลผล' => 'โน้ตบุ๊กประมวลผล',
        'เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับรองรับงานในด้านปัญญาประดิษฐ์' => 'โน้ตบุ๊ก AI',
        'เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับการใช้งานผ่านเว็บเบราว์เซอร์และบริการออนไลน์เป็นหลัก แบบที่ 1' => 'โน้ตบุ๊กเว็บ แบบ 1',
        'เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับการใช้งานผ่านเว็บเบราว์เซอร์และบริการออนไลน์เป็นหลัก แบบที่ 2' => 'โน้ตบุ๊กเว็บ แบบ 2',
    ];

    public const UNGROUPED_LABEL = 'ยังไม่จัดกลุ่ม';

    /**
     * จำนวนสินทรัพย์ที่ยังใช้ "ประเภทเดิม" (ประเภทที่ปิดใช้แล้ว) ทั้งระบบ — 2.9.1
     * ใช้ซ่อนเมนู "จัดกลุ่มประเภทสินทรัพย์" เมื่อเคลียร์ครบ (เป็น 0) และให้เมนูกลับมาเองถ้ามีของเก่าโผล่อีก
     */
    public static function legacyInventoryCount(): int
    {
        return \Illuminate\Support\Facades\DB::table('inventory as i')
            ->join('inventory_type as t', 'i.inv_type', '=', 't.id')
            ->where('t.is_active', false)
            ->count();
    }

    public static function shortName(?string $name): string
    {
        return self::SHORT_NAMES[$name] ?? (string) $name;
    }

    public const NETWORKS = ['ภายใน ทอ.', 'ภายนอก ทอ.'];

    public const USAGE_TYPES = ['ธุรการ(ทั่วไป)', 'ห้องตรวจ', 'ห้องตรวจ + ระบบคิว', 'หอผู้ป่วย', 'หอผู้ป่วยใน', 'ห้องผ่าตัด'];

    /**
     * ไอคอน Font Awesome 5 (solid) ตามชื่อประเภท — ใช้ในตารางรายการ (2.10.0)
     * ลำดับสำคัญ: โน้ตบุ๊ก/แท็บเล็ต/แม่ข่าย ต้องเช็กก่อนคำว่า "คอมพิวเตอร์", จอรับภาพก่อนจอ
     */
    public static function icon(?string $label): string
    {
        $t = mb_strtolower((string) $label);
        $map = [
            'laptop' => ['โน้ตบุ๊ก', 'labtop', 'laptop', 'notebook'],
            'tablet-alt' => ['แท็บเล็ต', 'tablet', 'ipad'],
            'server' => ['แม่ข่าย', 'server'],
            'print' => ['เครื่องพิมพ์', 'printer', 'ink tank', 'multifunction'],
            'file-image' => ['สแกน', 'scanner'],
            'chalkboard' => ['จอรับภาพ', 'screen'],
            'photo-video' => ['โปรเจค', 'projector'],
            'tv' => ['โทรทัศน์', 'tv', 'monitor', 'จอ'],
            'video' => ['กล้อง', 'camera'],
            'volume-up' => ['ขยายเสียง', 'speaker', 'ลำโพง'],
            'network-wired' => ['switch', 'router', 'เครือข่าย'],
            'desktop' => ['คอมพิวเตอร์', 'desktop', 'all in one', 'pc'],
        ];
        foreach ($map as $icon => $words) {
            foreach ($words as $w) {
                if (str_contains($t, $w)) {
                    return $icon;
                }
            }
        }

        return 'cube';
    }

    public static function groupLabel(?int $group): string
    {
        return self::GROUP_LABELS[$group] ?? self::UNGROUPED_LABEL;
    }

    /**
     * ระดับ CPU จากข้อความรุ่น CPU: office / processing1 / processing2 / null (บอกไม่ได้)
     * อิงวงเล็บใน 14 รายการ: (Pentium/Core i3/Ryzen 3) = สำนักงาน, (Core i7/Ryzen 7) = ประมวลผลแบบที่ 2
     */
    public static function cpuTier(?string $cpu): ?string
    {
        $cpu = strtolower((string) $cpu);
        if ($cpu === '') {
            return null;
        }
        if (preg_match('/core\s*i[79]|\bi[79]\b|ryzen\s*[79]|xeon|threadripper/', $cpu)) {
            return 'processing2';
        }
        if (preg_match('/core\s*i5|\bi5\b|ryzen\s*5/', $cpu)) {
            return 'processing1';
        }
        if (preg_match('/core\s*i3|\bi3\b|ryzen\s*3|pentium|celeron|core\s*2|core2|athlon|atom|\bamd a\d|\ba\d{1,2}-\d/', $cpu)) {
            return 'office';
        }
        return null;
    }

    /**
     * ข้อเสนอประเภทใหม่ให้ครุภัณฑ์ที่ใช้ประเภทเดิม
     *  - คอมพิวเตอร์ (Desktop/Labtop): ดูจากรุ่น CPU (ทาง ก. ที่พี่เลือก 2026-12-04)
     *  - อุปกรณ์อื่น: ถ้าตรงกับ 14 รายการให้ใช้รายการนั้น ไม่ตรงให้เป็น "อื่นๆ" + ชื่อเดิม (พี่ตอบ 2026-12-04)
     *
     * @return array{type: string, other: ?string, reason: string}
     */
    public static function suggest(string $legacyType, ?string $cpu, ?string $model = null): array
    {
        $tier = self::cpuTier($cpu);
        $name = trim($legacyType);
        $other = fn (string $reason) => ['type' => self::OTHER_TYPE, 'other' => $name, 'reason' => $reason];

        switch (strtolower($name)) {
            case 'desktop':
                return match ($tier) {
                    'office'      => ['type' => 'เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน', 'other' => null, 'reason' => 'CPU ระดับ Pentium/i3/Ryzen 3'],
                    'processing1' => ['type' => 'เครื่องคอมพิวเตอร์ สำหรับงานประมวลผล แบบที่ 1', 'other' => null, 'reason' => 'CPU ระดับ i5/Ryzen 5'],
                    'processing2' => ['type' => 'เครื่องคอมพิวเตอร์ สำหรับงานประมวลผล แบบที่ 2', 'other' => null, 'reason' => 'CPU ระดับ i7/Ryzen 7 ขึ้นไป'],
                    default       => $other('ไม่ทราบรุ่น CPU จึงจัดเข้าประเภทไม่ได้'),
                };
            case 'labtop':
            case 'laptop':
                return match ($tier) {
                    'office'                     => ['type' => 'เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับงานสำนักงาน', 'other' => null, 'reason' => 'CPU ระดับ Pentium/i3/Ryzen 3'],
                    'processing1', 'processing2' => ['type' => 'เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับงานประมวลผล', 'other' => null, 'reason' => 'CPU ระดับ i5 ขึ้นไป'],
                    default                      => $other('ไม่ทราบรุ่น CPU จึงจัดเข้าประเภทไม่ได้'),
                };
            case 'projector':
                return ['type' => 'เครื่องมัลติมีเดียโปรเจคเตอร์', 'other' => null, 'reason' => 'ตรงกับ 14 รายการ'];
            case 'scanner':
                return ['type' => 'สแกนเนอร์ สำหรับงานเก็บเอกสารระดับศูนย์บริการ แบบที่ 2', 'other' => null, 'reason' => 'ตรงกับ 14 รายการ'];
            case 'printer':
                $m = strtolower((string) $model);
                if (preg_match('/multi\s*-?\s*function|\bmfp\b|\bmf\d|all[\s-]*in[\s-]*one/', $m)) {
                    return ['type' => 'เครื่องพิมพ์ Multifunction ชนิดเลเซอร์ หรือชนิด LED ขาวดำ', 'other' => null, 'reason' => 'รุ่นระบุ Multifunction/MFP'];
                }
                if (preg_match('/ink\s*tank|smart\s*tank|eco\s*tank|\bepson\s*l\d|\bl\d{3,4}\b|\bg\d{3,4}\b|dcp-t\d/', $m)) {
                    return ['type' => 'เครื่องพิมพ์แบบฉีดหมึกพร้อมติดตั้งถังหมึกพิมพ์ (Ink Tank Printer)', 'other' => null, 'reason' => 'รุ่นเป็นแบบ Ink Tank'];
                }
                return $other('ระบุรุ่นเครื่องพิมพ์ใน 14 รายการไม่ได้');
            default:
                return $other('ไม่ตรงกับ 14 รายการ');
        }
    }

    /** เทียบชื่อประเภทแบบไม่สนช่องว่าง/ตัวพิมพ์ และแก้คำสะกดที่พบบ่อย (ใช้ร่วมกับ migration และการนำเข้า) */
    public static function normalizeName(?string $name): string
    {
        $name = str_replace(['เเ', 'โน้ตบุ๊ค', 'เท็ปเล็ต'], ['แ', 'โน้ตบุ๊ก', 'ท็บเล็ต'], (string) $name);

        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)));
    }

    /**
     * ชื่อประเภทจากไฟล์สำรวจ → ประเภทในระบบ
     * ตรงกับชื่อใน 3 กลุ่ม = ใช้เลย · Desktop/Labtop/Printer... = suggest() · อื่น ๆ = "อื่นๆ" + ข้อความเดิม
     *
     * @param  array<string,int>  $activeIdsByNorm  normalizeName(ชื่อ) => id ของประเภทที่เปิดใช้
     * @return array{id:int, other:?string, reason:string}
     */
    public static function resolve(?string $raw, ?string $cpu, ?string $model, array $activeIdsByNorm): array
    {
        $raw = trim((string) $raw);
        $otherId = $activeIdsByNorm[self::normalizeName(self::OTHER_TYPE)];
        if ($raw === '') {
            return ['id' => $otherId, 'other' => 'ไม่ระบุชนิดเครื่อง', 'reason' => 'ไฟล์ไม่ระบุชนิดเครื่อง'];
        }
        if (isset($activeIdsByNorm[self::normalizeName($raw)])) {
            return ['id' => $activeIdsByNorm[self::normalizeName($raw)], 'other' => null, 'reason' => 'ชื่อตรงกับรายการ'];
        }
        $s = self::suggest($raw, $cpu, $model);

        return [
            'id' => $activeIdsByNorm[self::normalizeName($s['type'])] ?? $otherId,
            'other' => $s['other'],
            'reason' => $s['reason'],
        ];
    }
}
