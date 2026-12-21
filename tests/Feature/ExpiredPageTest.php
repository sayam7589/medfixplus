<?php

namespace Tests\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * 2.15.14 — token หมดอายุ (419): เดิมขึ้นหน้า "Page Expired" ภาษาอังกฤษ (พี่เจอตอนกดยืนยันนำเข้า หลังมีการสลับบัญชีในแท็บอื่น)
 * ต้องพากลับหน้าเดิมในเว็บเรา พร้อมข้อความไทยว่ายังไม่ได้บันทึก · Referer จากเว็บอื่นต้องไม่ถูกใช้ (กัน open redirect)
 */
class ExpiredPageTest extends TestCase
{
    use MedfixDatabase;

    private function render(array $server, array $input = [])
    {
        $request = Request::create('/inventory_import/x/apply', 'POST', $input, [], [], $server);
        $request->setLaravelSession($this->app['session.store']);
        $this->app->instance('request', $request);

        return $this->app->make(ExceptionHandler::class)->render($request, new TokenMismatchException('CSRF token mismatch.'));
    }

    public function test_expired_form_goes_back_to_same_site_page_with_thai_message(): void
    {
        $res = $this->render(
            ['HTTP_HOST' => 'localhost', 'HTTP_REFERER' => 'http://localhost/inventory_import/abc'],
            ['_token' => 'old', 'inv_name' => 'คงค่าไว้', 'password' => 'ห้ามเก็บ']
        );
        $this->assertSame(302, $res->getStatusCode());
        $this->assertSame('http://localhost/inventory_import/abc', $res->headers->get('Location'));
        $this->assertStringContainsString('หน้านี้หมดอายุแล้ว', (string) session('error'));
        $this->assertSame('คงค่าไว้', session('_old_input.inv_name'));
        $this->assertNull(session('_old_input.password'), 'ห้ามเก็บรหัสผ่านไว้ในค่าเดิม');
    }

    public function test_foreign_referer_is_not_followed(): void
    {
        $res = $this->render(['HTTP_HOST' => 'localhost', 'HTTP_REFERER' => 'https://evil.example/phish'], ['inv_name' => 'x']);
        $this->assertSame(302, $res->getStatusCode());
        $this->assertSame(route('login'), $res->headers->get('Location'));
        $this->assertNull(session('_old_input'), 'ไม่เก็บค่าที่ส่งมาจากเว็บอื่น');
    }

    public function test_json_requests_still_get_plain_419(): void
    {
        $res = $this->render(['HTTP_HOST' => 'localhost', 'HTTP_ACCEPT' => 'application/json']);
        $this->assertSame(419, $res->getStatusCode());
    }
}
