<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // 2.15.14: token หมดอายุ (419) — เปิดหน้าค้างนาน / เข้าสู่ระบบใหม่หรือสลับบัญชีในแท็บอื่น
        // เดิมขึ้นหน้า "Page Expired" ภาษาอังกฤษ (พี่เจอตอนกดยืนยันนำเข้า) → พากลับหน้าเดิมพร้อมบอกว่ายังไม่ได้บันทึก ให้กดใหม่
        $this->renderable(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }
            $message = 'หน้านี้หมดอายุแล้ว (เปิดค้างไว้นาน หรือมีการเข้าสู่ระบบใหม่ในแท็บอื่น) — ระบบยังไม่ได้บันทึกอะไร กรุณาตรวจข้อมูลแล้วกดอีกครั้ง';
            // กลับได้เฉพาะหน้าในเว็บเราเอง (กัน open redirect จาก Referer ของเว็บอื่น)
            $ref = (string) $request->headers->get('referer');
            $sameSite = $ref !== '' && parse_url($ref, PHP_URL_HOST) === $request->getHost();
            $back = $sameSite ? $ref : route('login');
            $response = redirect()->to($back)->with('error', $message);
            if ($sameSite) {
                $response->withInput($request->except(['_token', '_method', 'password', 'password_confirmation', 'current_password', 'code', 'otp']));
            }
            if (function_exists('alert')) {
                alert()->warning('หน้านี้หมดอายุแล้ว', $message);
            }

            return $response;
        });
    }
}
