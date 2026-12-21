<?php

namespace Tests\Feature;

use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * 2.15.13 — เปลี่ยนชื่อระบบเป็น MEDCAS (ระบบครุภัณฑ์สายสื่อสาร กรมแพทย์ทหารอากาศ)
 * โลโก้ใหม่ (กากบาทแพทย์ + คลื่นสัญญาณ) ทุกหน้าที่มีแบรนด์ · ภาพหน้า login เป็นอุปกรณ์สื่อสาร · ไม่มีชื่อเก่าโผล่บนหน้าจอ
 */
class MedcasBrandTest extends TestCase
{
    use MedfixDatabase;

    private function visible(string $html): string
    {
        return preg_replace('/<!--.*?-->/s', '', $html);
    }

    public function test_login_page_uses_new_name_logo_and_scene(): void
    {
        $html = $this->visible($this->get('/login')->assertOk()->getContent());
        $this->assertStringContainsString('<title>เข้าสู่ระบบ — MEDCAS</title>', $html);
        $this->assertStringContainsString('MED<b>CAS</b>', $html);
        // 2.15.16: คำอธิบายใต้ชื่อระบบ (พี่ขอ) — ทั้งแผงแบรนด์และหัวฝั่งมือถือ
        $this->assertSame(2, substr_count($html, 'ระบบรวบรวมครุภัณฑ์สายสื่อสาร'));
        // 2.15.17: แผงแบรนด์ — ภาษาไทยบรรทัดเดียวกัน ภาษาอังกฤษบรรทัดล่าง
        $this->assertStringContainsString('<div class="mf-brand-sub">ระบบรวบรวมครุภัณฑ์สายสื่อสาร กรมแพทย์ทหารอากาศ</div>', $html);
        $this->assertStringContainsString('<div class="mf-brand-co">Medical Communication Asset System</div>', $html);
        $this->assertStringNotContainsString('และใบแจ้งซ่อม', $html);
        $this->assertStringContainsString('กรมแพทย์ทหารอากาศ', $html);
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'class="mf-mark"'), 'โลโก้ทั้งฝั่งมือถือและแผงแบรนด์');
        $this->assertStringContainsString('img/medcas-icon.svg', $html, 'favicon');
        $this->assertStringContainsString('mf-wave', $html, 'คลื่นสัญญาณบนจอคอมในภาพ');
        $this->assertStringContainsString('<rect x="188" y="104" width="204" height="128" rx="12" fill="url(#mfgScreen)"/>', $html, 'ตรงกลางเป็นจอคอม (พี่ขอแทนเสาสัญญาณ)');
        $this->assertStringNotContainsString('MEDFIX', $html);
        $this->assertStringNotContainsString('FIX+</b>', $html);
        $this->assertStringNotContainsString('fa-briefcase-medical', $html);
    }

    public function test_admin_layout_and_public_pages_use_new_brand(): void
    {
        $this->makeDepartment('SV');
        $admin = $this->makeUser(['user', 'admin', 'SV']);
        $html = $this->visible($this->actingAs($admin)->get('/dashboard')->assertOk()->getContent());
        $this->assertStringContainsString('<span class="brand-text">MED<b>CAS</b></span>', $html);
        $this->assertStringNotContainsString('mf-brand-tag', $html, '2.15.17: แถบเมนูมีแค่ MEDCAS ไม่มีคำอธิบายภาษาไทย');
        $this->assertStringContainsString('class="mf-mark"', $html);
        $this->assertStringContainsString('MEDCAS v' . config('medfix.version'), $html);
        $this->assertStringNotContainsString('MEDFIX', $html);
        $this->assertStringNotContainsString('fa-briefcase-medical', $html);

        foreach (['/inventory_search', '/tutorial'] as $url) {
            $res = $this->actingAs($admin)->get($url);
            if ($res->getStatusCode() !== 200) {
                continue;
            }
            $page = $this->visible($res->getContent());
            $this->assertStringNotContainsString('MEDFIX', $page, $url);
            $this->assertStringContainsString('MEDCAS', $page, $url);
        }
    }

    public function test_logo_component_renders_accessible_svg(): void
    {
        $svg = (string) $this->blade('<x-medcas-mark />');
        $this->assertStringContainsString('aria-hidden="true"', $svg);
        $this->assertStringContainsString('viewBox="0 0 32 32"', $svg);
        $this->assertStringContainsString('currentColor', $svg);
        // กากบาทอยู่กลางพอดี (กึ่งกลาง 16,16 ของ viewBox 32) — พี่ทักว่าแบบแรกเบี้ยว
        $this->assertStringContainsString('<path d="M13.8 9.8h4.4v4h4v4.4h-4v4h-4.4v-4h-4v-4.4h4z"', $svg);
        $this->assertSame(4, substr_count($svg, 'stroke-linecap="round"'), 'คลื่นซ้าย 2 วง ขวา 2 วง');
    }
}
