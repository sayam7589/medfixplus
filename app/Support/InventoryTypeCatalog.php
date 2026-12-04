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

    public const NETWORKS = ['ภายใน ทอ.', 'ภายนอก ทอ.'];

    public const USAGE_TYPES = ['ธุรการ(ทั่วไป)', 'ห้องตรวจ', 'ห้องตรวจ + ระบบคิว', 'หอผู้ป่วย', 'หอผู้ป่วยใน', 'ห้องผ่าตัด'];

    public static function groupLabel(?int $group): string
    {
        return self::GROUP_LABELS[$group] ?? 'ยังไม่จัดกลุ่ม';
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
     * ข้อเสนอประเภทใหม่ให้ครุภัณฑ์ที่ใช้ประเภทเดิม (ทาง ก. ที่พี่เลือก)
     *
     * @return array{type: string, other: ?string, reason: string}|null  null = เดาไม่ได้ ต้องจัดเอง
     */
    public static function suggest(string $legacyType, ?string $cpu): ?array
    {
        $tier = self::cpuTier($cpu);

        switch (strtolower(trim($legacyType))) {
            case 'desktop':
                return match ($tier) {
                    'office'      => ['type' => 'เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน', 'other' => null, 'reason' => 'CPU ระดับ Pentium/i3/Ryzen 3'],
                    'processing1' => ['type' => 'เครื่องคอมพิวเตอร์ สำหรับงานประมวลผล แบบที่ 1', 'other' => null, 'reason' => 'CPU ระดับ i5/Ryzen 5'],
                    'processing2' => ['type' => 'เครื่องคอมพิวเตอร์ สำหรับงานประมวลผล แบบที่ 2', 'other' => null, 'reason' => 'CPU ระดับ i7/Ryzen 7 ขึ้นไป'],
                    default       => null,
                };
            case 'labtop':
            case 'laptop':
                return match ($tier) {
                    'office'                     => ['type' => 'เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับงานสำนักงาน', 'other' => null, 'reason' => 'CPU ระดับ Pentium/i3/Ryzen 3'],
                    'processing1', 'processing2' => ['type' => 'เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับงานประมวลผล', 'other' => null, 'reason' => 'CPU ระดับ i5 ขึ้นไป'],
                    default                      => null,
                };
            case 'projector':
                return ['type' => 'เครื่องมัลติมีเดียโปรเจคเตอร์', 'other' => null, 'reason' => 'มีประเภทโปรเจคเตอร์ประเภทเดียว'];
            case 'scanner':
                return ['type' => 'สแกนเนอร์ สำหรับงานเก็บเอกสารระดับศูนย์บริการ แบบที่ 2', 'other' => null, 'reason' => 'มีประเภทสแกนเนอร์ประเภทเดียว'];
            case 'monitor':
                return ['type' => self::OTHER_TYPE, 'other' => 'Monitor', 'reason' => 'จอแสดงภาพไม่อยู่ใน 2 กลุ่มแรก'];
            case 'camera':
                return ['type' => self::OTHER_TYPE, 'other' => 'Camera', 'reason' => 'ไม่แน่ใจว่าเป็นกล้องวิดีทัศน์ — เก็บชื่อเดิมไว้ในอื่นๆ'];
            default:
                // Printer มี 3 ประเภทในกลุ่ม 1 เดาไม่ได้ ให้ admin เลือกเอง
                return null;
        }
    }
}
