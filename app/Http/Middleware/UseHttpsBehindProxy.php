<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * 2.12.4 — production อยู่หลัง Cloudflare: ผู้ใช้ใช้ https แต่ Cloudflare ส่งต่อมาที่เซิร์ฟเวอร์เป็น http
 * → route()/url() สร้างลิงก์ http:// · Cloudflare แก้ให้เฉพาะ href/src บางจุด ไม่แก้ formaction และลิงก์ในสคริปต์
 * อาการที่เจอ: ปุ่ม "ทดลองนำเข้า (ไม่บันทึก)" ส่งฟอร์มไป http → เบราว์เซอร์เตือนไม่ปลอดภัย → 419 PAGE EXPIRED
 *
 * ให้ลิงก์ที่สร้างใช้ https เมื่อคำขอนี้มาทาง https จริง (header ของ Cloudflare/reverse proxy) หรือ APP_URL เป็น https
 * ทำต่อคำขอ ไม่ใช่ตอน boot (เครื่อง dev ที่ไม่มี proxy ยังเป็น http ตามเดิม)
 * ไม่ได้เปลี่ยนความเชื่อถือ IP/host จาก header — มีผลแค่ scheme ของลิงก์ที่ระบบสร้าง
 */
class UseHttpsBehindProxy
{
    public function handle(Request $request, Closure $next): Response
    {
        $https = $request->isSecure()
            || $request->header('X-Forwarded-Proto') === 'https'
            || str_contains((string) $request->header('CF-Visitor'), '"https"')
            || str_starts_with((string) config('app.url'), 'https://');

        URL::forceScheme($https ? 'https' : null);

        return $next($request);
    }
}
