<?php

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/**
 * ส่งข้อความผ่าน LINE Notify
 *
 * @param string $message ข้อความที่ต้องการส่ง
 * @return bool ผลลัพธ์การส่ง (true: สำเร็จ, false: ล้มเหลว)
 */

if (!function_exists('toThaiDateFormat')) {
    function toThaiDateFormat($dateTime)
    {
        // แปลง string วันเวลาให้เป็น timestamp
        $timestamp = strtotime($dateTime);

        // กำหนดชื่อเดือนภาษาไทย
        $thaiMonths = [
            1 => 'ม.ค.',
            2 => 'ก.พ.',
            3 => 'มี.ค.',
            4 => 'เม.ย.',
            5 => 'พ.ค.',
            6 => 'มิ.ย.',
            7 => 'ก.ค.',
            8 => 'ส.ค.',
            9 => 'ก.ย.',
            10 => 'ต.ค.',
            11 => 'พ.ย.',
            12 => 'ธ.ค.'
        ];

        // ดึงค่าวัน เดือน ปี เวลา
        $day = date('j', $timestamp);
        $month = $thaiMonths[(int)date('n', $timestamp)];
        $year = date('Y', $timestamp) + 543;
        $time = date('H:i', $timestamp);

        // รวมผลลัพธ์ให้เป็นรูปแบบที่ต้องการ
        return "$day $month $year $time";
    }
}
if (!function_exists('toThaiDateFormatWithoutTime')) {
    function toThaiDateFormatWithoutTime($dateTime)
    {
        // แปลง string วันเวลาให้เป็น timestamp
        $timestamp = strtotime($dateTime);
        if ($dateTime == '0000-00-00') {
            return "ไม่ระบุ";
        } else {
            // กำหนดชื่อเดือนภาษาไทย
            $thaiMonths = [
                1 => 'ม.ค.',
                2 => 'ก.พ.',
                3 => 'มี.ค.',
                4 => 'เม.ย.',
                5 => 'พ.ค.',
                6 => 'มิ.ย.',
                7 => 'ก.ค.',
                8 => 'ส.ค.',
                9 => 'ก.ย.',
                10 => 'ต.ค.',
                11 => 'พ.ย.',
                12 => 'ธ.ค.'
            ];

            // ดึงค่าวัน เดือน ปี
            $day = date('j', $timestamp);
            $month = $thaiMonths[(int)date('n', $timestamp)];
            $year = date('Y', $timestamp) + 543;

            // รวมผลลัพธ์ให้เป็นรูปแบบที่ต้องการ
            return "$day $month $year";
        }
    }
}

if (!function_exists('translateStatus')) {
    function translateStatus($status)
    {
        // กำหนดค่าแปลงสถานะ
        $statusMapping = [
            0 => 'อยู่ระหว่างดำเนินการ',
            1 => 'ซ่อมสำเร็จ',
            2 => 'ส่งกลับหน่วย',
            3 => 'ชำรุด',
        ];

        // ตรวจสอบสถานะ และส่งค่าที่แปลงแล้ว
        return $statusMapping[$status] ?? 'สถานะไม่รู้จัก'; // หากไม่พบสถานะใน mapping ให้ส่งค่าที่ไม่รู้จัก
    }
}
function getThaiMonthAbbreviation($monthNumber)
{
    $thaiMonths = [
        1 => 'ม.ค.',
        2 => 'ก.พ.',
        3 => 'มี.ค.',
        4 => 'เม.ย.',
        5 => 'พ.ค.',
        6 => 'มิ.ย.',
        7 => 'ก.ค.',
        8 => 'ส.ค.',
        9 => 'ก.ย.',
        10 => 'ต.ค.',
        11 => 'พ.ย.',
        12 => 'ธ.ค.'
    ];

    return $thaiMonths[$monthNumber] ?? null;
}

// หมายเหตุ: ฟังก์ชันนี้เคยถูก comment ไว้ ทำให้ NotifyController::send() เรียกแล้วเกิด fatal error
// กู้คืนเพื่อให้ endpoint /notify ทำงานได้ (ถ้าไม่ได้ตั้ง LINE_NOTIFY_TOKEN จะคืน false อย่างปลอดภัย)
if (!function_exists('sendLineNotify')) {
    function sendLineNotify(string $message): bool
    {
        // รับ Access Token จากไฟล์ .env
        $token = env('LINE_NOTIFY_TOKEN');

        if (!$token) {
            Log::error('LINE_NOTIFY_TOKEN ไม่ได้ถูกตั้งค่าในไฟล์ .env');
            return false;
        }

        // สร้าง Guzzle HTTP Client
        $client = new Client();

        try {
            // ส่ง POST request ไปยัง LINE Notify API
            $response = $client->request('POST', 'https://notify-api.line.me/api/notify', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                ],
                'form_params' => [
                    'message' => $message,
                ],
            ]);

            // ตรวจสอบสถานะการตอบกลับ
            if ($response->getStatusCode() === 200) {
                return true;
            }

            Log::error('LINE Notify ส่งข้อความไม่สำเร็จ: ' . $response->getBody());
            return false;
        } catch (\Exception $e) {
            // จัดการกับข้อผิดพลาด
            Log::error('LINE Notify Error: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('getPrefixShortById')) {
    /**
     * แปลง id เป็น prefix_short
     *
     * @param int $id
     * @return string|null
     */
    function getPrefixShortById($id)
    {
        // เปลี่ยน 'prefixes' เป็นชื่อของตารางที่เก็บ prefix ของคุณ
        $prefix = DB::table('prefix')->where('id', $id)->value('prefix_short');

        return $prefix ?: null; // คืนค่า prefix_short หรือ null หากไม่พบ
    }
}

if (!function_exists('getPanakGongById')) {
    /**
     * แปลง id เป็น panak / gong
     *
     * @param int $id
     * @return string|null
     */
    function getPanakGongById($id)
    {
        // ดึงข้อมูลจากตาราง department ตาม id ที่กำหนด
        $department = DB::table('department')->where('id', $id)->first();

        if ($department) {
            return $department->panag . ' / ' . $department->gong; // คืนค่ารูปแบบ panak / gong
        }

        return null; // คืนค่า null หากไม่พบ
    }
}

function getInvDetailsById($id)
{
    // ดึงข้อมูลจากตาราง inventory ตาม id ที่กำหนด
    $inventory = DB::table('inventory')->where('id', $id)->first();

    if ($inventory) {
        return $inventory->inv_name; // คืนค่ารูปแบบ inv_name (inv_brand / inv_model)
    }

    return null; // คืนค่า null หากไม่พบ
}

if (!function_exists('logAccessDenied')) {
    /**
     * บันทึกเหตุ "ถูกปฏิเสธสิทธิ์" ลง log (ให้ Blue team ตรวจย้อนหลังได้)
     * เก็บเฉพาะ id/username/IP/URL — ไม่เก็บรหัสผ่าน OTP หรือ token
     *
     * @param string $reason  เหตุผลสั้น ๆ เช่น 'role', 'department'
     * @param array  $context ข้อมูลเพิ่ม เช่น id รายการที่พยายามเข้าถึง
     */
    function logAccessDenied(string $reason, array $context = []): void
    {
        $request = request();
        $user = auth()->user();

        Log::warning('ACCESS_DENIED', array_merge([
            'reason'   => $reason,
            'user_id'  => $user?->id,
            'username' => $user?->username,
            'method'   => $request?->method(),
            'url'      => $request?->path(),
            'ip'       => $request?->ip(),
        ], $context));
    }
}

/*
 * ปีติดตั้งแบบ พ.ศ. (2.9.0) — ในฐานข้อมูลยังเก็บเป็นวันที่ ค.ศ. (Y-m-d) เหมือนเดิม
 * แสดง/กรอกเป็น พ.ศ. ให้ตรงกับส่วนอื่นของระบบ
 */
if (!function_exists('setupDateValid')) {
    function setupDateValid($date): bool
    {
        if ($date === null || $date === '' || str_starts_with((string) $date, '0000')) {
            return false;
        }
        return strtotime((string) $date) !== false;
    }
}

if (!function_exists('thaiDateBE')) {
    /** "15 มี.ค. 2567" · ว่าง/0000-00-00 → $empty (เดิม null ได้ 1 ม.ค. 2513) */
    function thaiDateBE($date, string $empty = 'ไม่ระบุ'): string
    {
        return setupDateValid($date) ? toThaiDateFormatWithoutTime(substr((string) $date, 0, 10)) : $empty;
    }
}

if (!function_exists('dateToBeInput')) {
    /** "2024-03-15" → "15/03/2567" (ค่าในช่องกรอก) */
    function dateToBeInput($date): string
    {
        if (!setupDateValid($date)) {
            return '';
        }
        $ts = strtotime((string) $date);
        return date('d/m/', $ts) . ((int) date('Y', $ts) + 543);
    }
}

if (!function_exists('beInputToDate')) {
    /**
     * "15/03/2567" หรือ "15-3-2567" → "2024-03-15" · ว่าง → null · รูปแบบผิด → false
     * รับ Y-m-d (ค.ศ.) เดิมได้ด้วย เผื่อข้อมูลจากการนำเข้า/ระบบอื่น
     */
    function beInputToDate($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : false;
        }
        if (!preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', $value, $m)) {
            return false;
        }
        [$d, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        if ($y < 2400 || $y > 2700) {
            return false; // ต้องเป็นปี พ.ศ.
        }
        $y -= 543;
        return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : false;
    }
}

if (!function_exists('asset_v')) {
    /**
     * asset() + ?v=<เวลาแก้ไขไฟล์> — 2.10.1
     * ไฟล์ CSS/JS ของเราถูก cache ไว้ทั้งที่เบราว์เซอร์และ Cloudflare (max-age 4 ชม.)
     * พอ deploy แล้วหน้า HTML ใหม่ได้ CSS เก่า → หน้าพัง · ใส่เลขเวอร์ชันให้ URL เปลี่ยนทุกครั้งที่ไฟล์เปลี่ยน
     */
    function asset_v(string $path): string
    {
        $file = public_path($path);

        return asset($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
    }
}
