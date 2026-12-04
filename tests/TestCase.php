<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // กันพลาด: ถ้า config ถูก cache ไว้ (php artisan config:cache) ค่าใน phpunit.xml จะไม่ถูกใช้
        // แล้วเทสต์อาจไปแตะฐานข้อมูลจริง — หยุดทันทีถ้าไม่ใช่ sqlite ในหน่วยความจำ
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            $this->fail('เทสต์ต้องรันบน sqlite :memory: เท่านั้น — รัน php artisan config:clear ก่อน');
        }

        // ห้ามยิง HTTP ออกนอกเครื่อง (API ทอ., LINE ฯลฯ) — เทสต์ต้องจำลองด้วย Http::fake() เอง
        Http::preventStrayRequests();
    }
}
