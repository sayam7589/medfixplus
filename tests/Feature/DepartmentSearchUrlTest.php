<?php

namespace Tests\Feature;

use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/** 2.15.9 — ช่องค้นหาหน่วยต้องเรียก /departments/search ของเครื่องที่เปิดอยู่ ไม่ใช่ medfix.site ตายตัว (เดิม dev ไปดึงข้อมูลระบบจริง) */
class DepartmentSearchUrlTest extends TestCase
{
    use MedfixDatabase;

    public function test_asset_pages_call_department_search_on_same_host(): void
    {
        $this->setUpMedfixDatabase();
        $d = $this->makeDepartment('AAA');
        $u = $this->makeUser(['user', 'admin', 'superadmin', 'AAA']);
        $inv = $this->makeInventory($d, ['inv_name' => 'PC-URL-01']);

        $pages = ['/inventorys_create', route('inventorys.edit', $inv->id, false), route('inventory', $inv->id, false)];
        foreach ($pages as $url) {
            $html = $this->actingAs($u)->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('//medfix.site/departments/search', $html, $url);
            $this->assertStringContainsString("url: '/departments/search'", $html, $url);
        }
    }

    public function test_department_search_answers_logged_in_user_only(): void
    {
        $this->setUpMedfixDatabase();
        $this->makeDepartment('AAA');
        $u = $this->makeUser(['user', 'AAA']);

        $this->get('/departments/search?query=A')->assertRedirect();
        $this->actingAs($u)->getJson('/departments/search?query=A')->assertOk()->assertJsonStructure([['id']]);
    }
}
