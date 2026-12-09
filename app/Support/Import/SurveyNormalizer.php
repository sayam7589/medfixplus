<?php

namespace App\Support\Import;

use App\Support\InventoryTypeCatalog;
use RuntimeException;

/**
 * แปลงแถวจากไฟล์สำรวจคอมพิวเตอร์ (แผ่น COMPUTER) ให้เป็นค่าที่ระบบเก็บ + เก็บคำเตือนของแต่ละแถว
 * จับคอลัมน์จาก "หัวตาราง" ไม่ใช่ตำแหน่ง จึงทนต่อการสลับคอลัมน์
 */
class SurveyNormalizer
{
    /** ลำดับมีผล: คำที่เจาะจงกว่าต้องมาก่อน (เช่น ลิขสิทธิ์ของระบบปฏิบัติการ ก่อน ชื่อระบบปฏิบัติการ) */
    private const HEADERS = [
        'unit'        => ['สถานที่ติดตั้ง'],
        'name'        => ['computername', 'ชื่อเครื่องคอมพิวเตอร์'],
        'rtaf_serial' => ['หมายเลขพัสดุ'],
        'serial'      => ['serialnumber', 'serialno'],
        'brand'       => ['ยี่ห้อของอุปกรณ์', 'ยี่ห้อ'],
        'type'        => ['ชนิดเครื่อง'],
        'model'       => ['รุ่นของอุปกรณ์'],
        'cpu'         => ['รุ่นcpu', 'cpu'],
        'clock'       => ['สัญญาณนาฬิกา'],
        'mac'         => ['macaddress', 'mac'],
        'network'     => ['เครื่องข่ายที่ใช้', 'เครือข่ายที่ใช้', 'เครือข่าย'],
        'ram'         => ['ประเภทของram'],
        'ram_gb'      => ['ความจุของram'],
        'disk_type'   => ['ประเภทharddisk'],
        'disk_size'   => ['ความจุของharddisk'],
        'os_lic'      => ['ลิขสิทธิ์ของระบบปฏิบัติการ'],
        'os'          => ['ระบบปฏิบัติการ'],
        'office_lic'  => ['ลิขสิทธิ์ของโปรแกรมสำนักงาน'],
        'office'      => ['โปรแกรมสำนักงาน'],
        'av_lic'      => ['ลิขสิทธิ์ของโปรแกรมป้องกันไวรัส'],
        'av'          => ['โปรแกรมป้องกันไวรัส'],
        'project'     => ['จากโครงการ', 'โครงการ'],
        'year'        => ['ปีที่ติดตั้ง'],
        'phone'       => ['โทรศัพท์'],
        'person'      => ['ผู้รับผิดชอบ'],
        'usage'       => ['ประเภทการใช้งาน'],
        'status'      => ['สถานภาพ'],
        'note'        => ['หมายเหตุ'],
        'seq'         => ['ลำดับ'],
    ];

    /** แถวตัวอย่างในแม่แบบ (คอลัมน์ลำดับเขียนว่า "ตัวอย่าง") — ข้ามเสมอ (2.9.2) */
    public const EXAMPLE_MARK = 'ตัวอย่าง';

    private const REQUIRED = ['unit', 'name', 'serial', 'mac', 'type'];

    /** ค่าที่ถือว่า "ว่าง" */
    private const BLANKS = ['-', '--', '—', 'ไม่มี', 'ไม่ระบุ', 'ไม่ระบุข้อมูล', 'ไม่พบข้อมูล', 'ไม่ทราบ', 'n/a', 'na', 'none', 'null', '0'];

    /**
     * @param  array<int, array<int, string|null>>  $sheet  จาก SpreadsheetReader (คีย์ = เลขแถว Excel)
     * @param  array<int, array{id:int, short:string}>  $prefixes  คำนำหน้ายศ (id + ตัวย่อ)
     * @return array<int, array>  แถวที่แปลงแล้ว (คีย์ = เลขแถว Excel)
     */
    public static function normalize(array $sheet, array $prefixes = []): array
    {
        [$headerRow, $cols] = self::findHeader($sheet);
        usort($prefixes, fn ($a, $b) => mb_strlen($b['short']) <=> mb_strlen($a['short'])); // ยาวก่อน (ร.ต.หญิง ก่อน ร.ต.)

        $out = [];
        foreach ($sheet as $rowNo => $cells) {
            if ($rowNo <= $headerRow) {
                continue;
            }
            $get = fn (string $f) => isset($cols[$f]) ? self::clean($cells[$cols[$f]] ?? null) : null;
            if (isset($cols['seq']) && trim((string) ($cells[$cols['seq']] ?? '')) === self::EXAMPLE_MARK) {
                continue;
            }
            // แถวที่ไม่มีข้อมูลหลักเลย (แถวว่าง/แถวสรุปท้ายตาราง) ข้าม
            if ($get('name') === null && $get('serial') === null && $get('mac') === null && $get('type') === null) {
                continue;
            }
            $out[$rowNo] = self::row($get, $prefixes);
        }

        return $out;
    }

    /** @return array{0:int, 1:array<string,int>} */
    private static function findHeader(array $sheet): array
    {
        foreach (array_slice($sheet, 0, 15, true) as $rowNo => $cells) {
            $cols = [];
            foreach ($cells as $i => $text) {
                $key = mb_strtolower(preg_replace('/[\s()]+/u', '', (string) $text));
                if ($key === '') {
                    continue;
                }
                foreach (self::HEADERS as $field => $needles) {
                    if (isset($cols[$field])) {
                        continue;
                    }
                    foreach ($needles as $needle) {
                        if (str_contains($key, $needle)) {
                            $cols[$field] = $i;
                            continue 3;
                        }
                    }
                }
            }
            if (count(array_intersect(self::REQUIRED, array_keys($cols))) === count(self::REQUIRED)) {
                return [$rowNo, $cols];
            }
        }

        throw new RuntimeException('ไม่พบหัวตารางของไฟล์สำรวจ (ต้องมีคอลัมน์ สถานที่ติดตั้ง, ชื่อเครื่อง, Serial number, MAC Address, ชนิดเครื่อง)');
    }

    private static function clean(mixed $v): ?string
    {
        if ($v === null) {
            return null;
        }
        $v = trim(preg_replace('/\s+/u', ' ', (string) $v));
        if ($v === '' || in_array(mb_strtolower($v), self::BLANKS, true)) {
            return null;
        }

        return $v;
    }

    private static function row(callable $get, array $prefixes): array
    {
        $w = [];
        [$prefixId, $fname, $lname] = self::person($get('person'), $prefixes);
        [$osType, $osVersion] = self::os($get('os'), $w);

        return [
            'unit'       => $get('unit'),
            'brand'      => self::brand($get('brand')),
            'project'    => $get('project'),
            'type_raw'   => $get('type'),
            'keys'       => [
                'serial' => self::serialKey($get('serial')),
                'macs'   => self::macs($get('mac'), $w),
                'name'   => self::nameKey($get('name')),
            ],
            'fields'     => array_filter([
                'inv_name'               => $get('name'),
                'inv_rtaf_serial'        => $get('rtaf_serial'),
                'inv_serial_number'      => $get('serial'),
                'inv_model'              => $get('model'),
                'inv_cpu'                => $get('cpu'),
                'inv_cpu_clock'          => self::clock($get('clock')),
                'inv_mac_address'        => implode(' / ', self::macs($get('mac'), $ignore)) ?: null,
                'inv_network'            => self::network($get('network'), $w),
                'inv_ram'                => self::ram($get('ram'), $w),
                'inv_ram_speed'          => self::size($get('ram_gb'), 'RAM', $w),
                'inv_storage_type'       => self::disk($get('disk_type'), $w),
                'inv_storage_size'       => self::size($get('disk_size'), 'Harddisk', $w),
                'inv_os_type'            => $osType,
                'inv_os_version'         => $osVersion,
                'inv_os_copyright'       => self::licence($get('os_lic')),
                'inv_msoffice_version'   => self::office($get('office')),
                'inv_msoffice_copyright' => self::licence($get('office_lic')),
                'inv_antivirus'          => self::antivirus($get('av')),
                'inv_antivirus_copyright'=> self::licence($get('av_lic')),
                'inv_setup_year'         => self::year($get('year'), $w),
                'inv_usage_type'         => $get('usage'),
                'inv_status'             => self::status($get('status')),
                'inv_detail'             => $get('note'),
                'rec_prefix'             => $prefixId,
                'rec_fname'              => $fname,
                'rec_lname'              => $lname,
                'rec_personal_tel'       => $get('phone'),
            ], fn ($v) => $v !== null),
            'warnings'   => array_values(array_unique($w)),
        ];
    }

    public static function serialKey(?string $v): ?string
    {
        $k = strtoupper(preg_replace('/[\s\-_.]/', '', (string) $v));

        return strlen($k) >= 5 ? $k : null;
    }

    public static function nameKey(?string $v): ?string
    {
        $k = strtoupper(preg_replace('/\s+/', '', (string) $v));

        return strlen($k) >= 4 ? $k : null;
    }

    /** MAC หลายตัวในช่องเดียว (คั่น / , ;) · แก้ตัว O ที่พิมพ์แทนเลข 0 · คืนรูปแบบ AA-BB-CC-DD-EE-FF */
    public static function macs(?string $v, ?array &$w = []): array
    {
        $w ??= [];
        $out = [];
        foreach (preg_split('#[/,;|]+#', (string) $v) as $part) {
            $hex = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', $part));
            if ($hex === '') {
                continue;
            }
            $hex = str_replace('O', '0', $hex);
            if (preg_match('/^[0-9A-F]{12}$/', $hex)) {
                $out[] = implode('-', str_split($hex, 2));
            } else {
                $w[] = 'MAC Address ไม่ครบ 12 หลัก';
            }
        }

        return array_values(array_unique($out));
    }

    private static function clock(?string $v): ?string
    {
        if ($v === null || !preg_match('/\d+(\.\d+)?/', $v, $m)) {
            return null;
        }

        return rtrim(rtrim(number_format((float) $m[0], 2, '.', ''), '0'), '.');
    }

    private static function network(?string $v, array &$w): ?string
    {
        if ($v === null) {
            return null;
        }
        $k = preg_replace('/\s+/u', '', $v);
        if (str_contains($k, 'ภายใน')) {
            return 'ภายใน ทอ.';
        }
        if (str_contains($k, 'ภายนอก')) {
            return 'ภายนอก ทอ.';
        }
        $w[] = 'เครือข่ายไม่ใช่ ภายใน/ภายนอก ทอ.';

        return null;
    }

    private static function ram(?string $v, array &$w): ?string
    {
        if ($v === null) {
            return null;
        }
        if (preg_match('/^DDR\s*([2-5])$/i', $v, $m)) {
            return 'DDR' . $m[1];
        }
        $w[] = 'ประเภท RAM ไม่ถูกต้อง (' . mb_substr($v, 0, 20) . ')';

        return null;
    }

    /** ความจุ (GB) — รองรับ "512 GB", "1 TB", "16Gb" */
    private static function size(?string $v, string $label, array &$w): ?int
    {
        if ($v === null) {
            return null;
        }
        if (!preg_match('/(\d+(?:\.\d+)?)\s*(tb|gb|g)?/i', $v, $m)) {
            $w[] = "ความจุ {$label} ไม่ใช่ตัวเลข";

            return null;
        }
        $n = (float) $m[1];
        if (strtolower($m[2] ?? '') === 'tb') {
            $n *= 1024;
        }

        return $n > 0 ? (int) round($n) : null;
    }

    private static function disk(?string $v, array &$w): ?string
    {
        if ($v === null) {
            return null;
        }
        $k = strtolower(preg_replace('/\s+/', '', $v));
        $hasSsd = str_contains($k, 'ssd') || str_contains($k, 'm.2') || str_contains($k, 'nvme');
        $hasHdd = str_contains($k, 'hdd') || str_contains($k, 'harddisk');
        if ($hasSsd && $hasHdd) {
            return 'HDD+SSD';
        }
        if ($hasSsd) {
            return 'SSD';
        }
        if ($hasHdd) {
            return 'HDD';
        }
        $w[] = 'ประเภท Harddisk ไม่ถูกต้อง';

        return null;
    }

    /** @return array{0:?string, 1:?string} [inv_os_type, inv_os_version] */
    private static function os(?string $v, array &$w): array
    {
        if ($v === null) {
            return [null, null];
        }
        $k = strtolower($v);
        if (str_contains($k, 'mac')) {
            return ['macOS', 'macOS'];
        }
        if (str_contains($k, 'linux') || str_contains($k, 'ubuntu')) {
            return ['Linux', $v];
        }
        if (!preg_match('/win/', $k)) {
            $w[] = 'ระบบปฏิบัติการไม่ถูกต้อง';

            return [null, null];
        }
        $bit = preg_match('/(32|64)\s*-?\s*bit/', $k, $b) ? ' ' . $b[1] . ' bit' : '';
        if (preg_match('/\bxp\b|windowsxp|winxp/', $k)) {
            return ['Windows', 'Windows Xp'];
        }
        if (preg_match('/(?:windows|win)\s*(11|10|8\.1|8|7)/', $k, $m)) {
            $ver = $m[1] === '11' ? 'Windows 11' : 'Windows ' . $m[1] . $bit;

            return ['Windows', $ver];
        }

        return ['Windows', null];
    }

    private static function licence(?string $v): ?int
    {
        return match (true) {
            $v === null => null,
            str_contains($v, 'ไม่') => 0,
            str_contains($v, 'มี') => 1,
            default => null,
        };
    }

    private static function office(?string $v): ?string
    {
        if ($v === null) {
            return null;
        }
        $v = preg_replace('/^ms\s*-?\s*office/i', 'MS-Office', $v);

        return str_starts_with($v, 'MS-Office') ? $v : $v;
    }

    private static function antivirus(?string $v): ?string
    {
        if ($v === null) {
            return null;
        }
        $k = strtolower(preg_replace('/\s+/', '', $v));
        if (str_starts_with($k, 'deepinst')) {
            return 'Deep instinct';
        }
        if ($k === 'eset' || str_contains($k, 'nod')) {
            return 'ESET';
        }

        return $v;
    }

    /** ปีที่ติดตั้ง → วันที่ 1 ม.ค. ของปี ค.ศ. · รองรับ 61, 2561, 2018, serial วันที่ของ Excel, "65-69" */
    private static function year(?string $v, array &$w): ?string
    {
        if ($v === null) {
            return null;
        }
        if (!preg_match('/\d+(\.\d+)?/', $v, $m)) {
            return null; // เช่น "ไม่ระบุข้อมูล"
        }
        $n = (float) $m[0];
        if ($n > 20000) { // serial วันที่ของ Excel (นับจาก 1899-12-30)
            $y = (int) (new \DateTimeImmutable('1899-12-30'))->modify('+' . (int) $n . ' days')->format('Y');
        } else {
            $y = (int) $n;
            if ($y < 100) {
                $y += 2500; // 61 → 2561
            }
        }
        if ($y >= 2400) {
            $y -= 543;
        }
        if ($y < 1990 || $y > (int) date('Y')) {
            $w[] = 'ปีที่ติดตั้งผิดปกติ (' . mb_substr($v, 0, 12) . ')';

            return null;
        }

        return sprintf('%04d-01-01', $y);
    }

    private static function status(?string $v): ?int
    {
        return match (true) {
            $v === null => null,
            str_contains($v, 'ไม่') => 0,
            str_contains($v, 'ใช้') => 1,
            default => null,
        };
    }

    /** ชื่อยี่ห้อมาตรฐาน: ตัด "All in one" ออก, คอมประกอบรวมเป็นชื่อเดียว */
    public static function brand(?string $v): string
    {
        if ($v === null) {
            return 'ไม่ระบุ';
        }
        if (preg_match('/ประกอบ|เครื่อง\s*สอ|ยี่ห้อเคส/u', $v)) {
            return 'คอมประกอบ';
        }
        if (in_array(mb_strtolower($v), ['printer', 'อื่นๆ', 'อื่น ๆ'], true)) {
            return 'อื่นๆ';
        }
        $v = trim(preg_replace('/all[\s-]*in[\s-]*one/i', '', $v));

        return $v === '' ? 'ไม่ระบุ' : $v;
    }

    /** @return array{0:?int, 1:?string, 2:?string} [prefix id, ชื่อ, นามสกุล] */
    private static function person(?string $v, array $prefixes): array
    {
        if ($v === null) {
            return [null, null, null];
        }
        $prefixId = null;
        $compact = preg_replace('/\s+/u', '', $v);
        foreach ($prefixes as $p) {
            $short = preg_replace('/\s+/u', '', $p['short']);
            if ($short !== '' && str_starts_with($compact, $short)) {
                $prefixId = $p['id'];
                // ตัดคำนำหน้าออกจากข้อความเดิม (นับตามตัวอักษรที่ไม่ใช่ช่องว่าง)
                $len = mb_strlen($short);
                $i = 0;
                $taken = 0;
                while ($taken < $len && $i < mb_strlen($v)) {
                    if (!preg_match('/\s/u', mb_substr($v, $i, 1))) {
                        $taken++;
                    }
                    $i++;
                }
                $v = trim(mb_substr($v, $i));
                break;
            }
        }
        $parts = preg_split('/\s+/u', $v, 2);

        return [$prefixId, $parts[0] ?? null, $parts[1] ?? null];
    }

    /** ใช้ตอนเทียบชื่อประเภท */
    public static function typeKey(?string $v): string
    {
        return InventoryTypeCatalog::normalizeName($v);
    }
}
