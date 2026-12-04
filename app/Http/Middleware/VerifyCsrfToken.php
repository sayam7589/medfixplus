<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        // เดิมยกเว้น 'notify' และ '/line/webhook' — ปิด route ทั้งสองแล้ว (2026-12-04) จึงไม่ต้องยกเว้น
    ];
}
