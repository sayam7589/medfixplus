<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ใส่ security header พื้นฐานให้ทุก response ของแอป
 * - กันเว็บอื่นเอาหน้าเราไปซ้อนใน iframe (clickjacking)
 * - กัน browser เดาชนิดไฟล์เอง (MIME sniffing)
 * - ไม่ส่ง URL เต็มไปเว็บภายนอกผ่าน Referer
 * หมายเหตุ: HTTPS / HSTS ดูแลที่ Cloudflare (นอกขอบเขตของแอป)
 */
class SecurityHeaders
{
    private const HEADERS = [
        'X-Frame-Options' => 'SAMEORIGIN',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'microphone=(), geolocation=(), payment=()',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::HEADERS as $name => $value) {
            if (!$response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
