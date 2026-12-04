<?php

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * โมมองกะ — ท่าที่คุริมันจูบุกต้องทิ้งร่องรอยใน log
 * log ต้องไม่มีรหัสผ่าน / OTP / token
 */
class BlueTeamDetectionTest extends TestCase
{
    use MedfixDatabase;

    private function expectDenied(string $reason, ?callable $extra = null): void
    {
        Log::shouldHaveReceived('warning')->withArgs(function ($message, $context = []) use ($reason, $extra) {
            return $message === 'ACCESS_DENIED'
                && ($context['reason'] ?? null) === $reason
                && !empty($context['user_id'])
                && !empty($context['ip'])
                && ($extra === null || $extra($context));
        })->atLeast()->once();
    }

    public function test_role_denial_is_logged(): void
    {
        Log::spy();
        $user = $this->makeUser(['user']);

        $this->actingAs($user)->get('/users/permission')->assertRedirect(route('users.notpermission'));

        $this->expectDenied('role', fn ($c) => $c['required_role'] === 'superadmin' && $c['url'] === 'users/permission');
    }

    public function test_cross_department_attempts_are_logged(): void
    {
        Log::spy();
        $this->makeDepartment('AAA');
        $b = $this->makeInventory($this->makeDepartment('BBB'));
        $adminA = $this->makeUser(['user', 'admin', 'AAA']);

        $this->actingAs($adminA)->delete('/inventorys/' . $b->id);
        $this->actingAs($adminA)->get('/inventorys/' . $b->id);

        $this->expectDenied('department', fn ($c) => $c['action'] === 'inventory.destroy' && (int) $c['inventory_id'] === $b->id);
        $this->expectDenied('department', fn ($c) => $c['action'] === 'inventory.show');
    }

    public function test_admin_project_delete_attempt_is_logged(): void
    {
        Log::spy();
        $this->makeDepartment('AAA');
        $pid = $this->makeProject();
        $this->makeInventory($this->makeDepartment('BBB'), ['project_id' => $pid]);
        $adminA = $this->makeUser(['user', 'admin', 'AAA']);

        $this->actingAs($adminA)->delete('/projects_confirm/' . $pid);

        $this->expectDenied('role', fn ($c) => $c['required_role'] === 'superadmin' && str_starts_with($c['url'], 'projects_confirm'));
    }

    public function test_password_guessing_is_logged_without_the_password(): void
    {
        Log::spy();
        Http::fake(['otp.rtaf.mi.th/*' => Http::response([], 401)]);

        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['username' => 'victim', 'password' => 'secret-guess-' . $i]);
        }

        Log::shouldHaveReceived('warning')->with('MFA step 1 failed (password)', Mockery::on(
            fn ($c) => $c['username'] === 'victim' && !str_contains(json_encode($c), 'secret-guess')
        ))->times(5);
        Log::shouldHaveReceived('warning')->with('MFA step 1 throttled', Mockery::on(fn ($c) => $c['username'] === 'victim'))->once();
    }
}
