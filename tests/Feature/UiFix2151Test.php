<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * อุซางิ 2.15.1 (17 ธ.ค. 2026) — กันบั๊กหน้าตาหลัง 2.15.0 กลับมา
 * หน้าตาจริงตรวจด้วยชุดตรวจ UI (Chrome headless) ของทีม — เทสต์นี้กันคนเผลอลบกฎ/คลาสที่จำเป็น
 */
class UiFix2151Test extends TestCase
{
    private function css(): string
    {
        return file_get_contents(public_path('css/medfix-theme.css'));
    }

    public function test_table_rows_have_visible_separators(): void
    {
        // DataTables BS4 ตัดเส้นล่างของ td ใน table-bordered → ต้องใช้เส้นบนแทน และห้าม border-top: 0 ทับ
        $this->assertStringContainsString('border-top: 1px solid var(--mf-row-line) !important;', $this->css());
    }

    public function test_form_action_bar_is_a_floating_rounded_bar(): void
    {
        $css = $this->css();
        $this->assertMatchesRegularExpression('/\.mf-form-actions \{[^}]*bottom: \.75rem;[^}]*border-radius: var\(--mf-radius\) !important;/s', $css);
    }

    public function test_project_list_table_sits_in_a_card(): void
    {
        $src = file_get_contents(resource_path('views/projects/index.blade.php'));
        $this->assertStringNotContainsString('<div class="card-primary">', $src);
        $this->assertStringContainsString('<div class="card">', $src);
    }

    public function test_login_and_otp_use_the_split_auth_layout(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('class="mf-auth"', false)
            ->assertSee('class="mf-auth-brand"', false)
            ->assertSee('id="loginForm"', false)
            ->assertSee('id="pwToggle"', false);

        $otp = file_get_contents(resource_path('views/auth/otp.blade.php'));
        $this->assertStringContainsString("@include('auth.partials.brand')", $otp);
        $this->assertStringContainsString('id="otpForm"', $otp);
    }
}
