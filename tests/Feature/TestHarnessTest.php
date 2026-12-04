<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/** เฝ้าชั้นเทสต์: ต้องใช้ sqlite :memory: และต้องไม่มีอะไรยิงออกนอกเครื่อง */
class TestHarnessTest extends TestCase
{
    use MedfixDatabase;

    public function test_uses_in_memory_sqlite_only(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
    }

    public function test_outbound_http_is_blocked_unless_faked(): void
    {
        $this->expectException(\RuntimeException::class);
        Http::get('https://otp.rtaf.mi.th/api/v2/mfa/login');
    }

    public function test_bypass_mode_is_off_in_tests(): void
    {
        $this->assertFalse((bool) config('app.bypass_mfa_api'));
    }

    public function test_test_views_and_mysql_functions_work(): void
    {
        $dep = $this->makeDepartment('TST');
        $inv = $this->makeInventory($dep);

        $row = DB::table('view_inventory_department')->where('id', $inv->id)->first();
        $this->assertSame('TST', $row->dep_short_name);
        $this->assertSame(2026, DB::selectOne("select YEAR('2026-12-04') as y")->y);
        $this->assertSame('ab', DB::selectOne("select CONCAT(IF(1,'a','x'),'b') as c")->c);
    }
}
