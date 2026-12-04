<?php

namespace Tests\Feature;

use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use MedfixDatabase;

    public function test_login_page_sends_security_headers(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_redirect_responses_also_send_headers(): void
    {
        $this->get('/login/otp')
            ->assertRedirect()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_logged_in_pages_send_headers(): void
    {
        $user = $this->makeUser(['user']);
        $this->actingAs($user)->get('/inventory_search')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
