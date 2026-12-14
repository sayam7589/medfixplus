<?php

namespace Tests\Feature;

use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/** 2.12.7 ปุ่มอัปโหลด (ซ้าย) กับปุ่มดาวน์โหลดแม่แบบ (ขวา) หน้านำเข้าไฟล์ ใช้แบบเดียวกัน */
class ImportButtonsTest extends TestCase
{
    use MedfixDatabase;

    public function test_upload_and_template_buttons_share_the_same_style(): void
    {
        $super = $this->makeUser(['user', 'admin', 'superadmin']);
        $html = $this->actingAs($super)->get('/inventory_import')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<button type="submit" class="btn btn-primary btn-lg btn-block" id="impSubmit"/', $html);
        $this->assertMatchesRegularExpression('#<a href="[^"]*/inventory_import/template" class="btn btn-primary btn-lg btn-block mt-3">#', $html);
    }
}
