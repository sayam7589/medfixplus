<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use App\Support\QaAccounts;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * 2.12.5 บัญชีจำลอง QA + สวมสิทธิ์ (อุซางิ + โมมองกะ + คุริมันจู)
 * ข้อมูลทั้งหมดเป็นข้อมูลสมมติบน sqlite :memory:
 */
class QaImpersonationTest extends TestCase
{
    use MedfixDatabase;

    private function setupQa(): void
    {
        $this->artisan('medfix:qa', ['action' => 'setup'])->assertSuccessful();
    }

    private function qa(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    public function test_setup_creates_accounts_and_units_and_is_idempotent(): void
    {
        $this->setupQa();
        $this->setupQa();

        $this->assertSame(count(QaAccounts::ACCOUNTS), User::where('username', 'like', 'qa-test-%')->count());
        $this->assertSame(2, Department::whereIn('short_name', ['QATESTA', 'QATESTB'])->count());
        $this->assertTrue($this->qa('qa-test-admin-a')->hasAllRoles(['user', 'admin', 'QATESTA', 'qa-account']));
        $this->assertFalse($this->qa('qa-test-admin-a')->hasRole('superadmin'));
        $this->assertSame(['qa-account'], $this->qa('qa-test-norole')->getRoleNames()->all());
        $this->assertNull($this->qa('qa-test-user')->password);
    }

    public function test_superadmin_sees_switcher_only_after_setup(): void
    {
        $super = $this->makeUser(['user', 'admin', 'superadmin']);
        $this->actingAs($super)->get('/dashboard')->assertOk()->assertDontSee('data-qa-impersonate', false);

        $this->setupQa();
        $this->actingAs($super)->get('/dashboard')->assertOk()
            ->assertSee('data-qa-impersonate="qa-test-admin-a"', false)
            ->assertSee('โหมดทดสอบ QA: สวมสิทธิ์เป็น');
    }

    public function test_admin_never_sees_switcher(): void
    {
        $this->setupQa();
        $this->makeDepartment('AAA');
        $admin = $this->makeUser(['user', 'admin', 'AAA']);
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertDontSee('data-qa-impersonate', false);
    }

    public function test_superadmin_impersonates_qa_admin_and_gets_only_that_role(): void
    {
        $this->setupQa();
        $super = $this->makeUser(['user', 'admin', 'superadmin']);
        $qa = $this->qa('qa-test-admin-a');
        Log::spy();

        $this->actingAs($super)->post(route('qa.impersonate', $qa->id))->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($qa);
        Log::shouldHaveReceived('info')->with('QA_IMPERSONATE_START', \Mockery::on(
            fn ($ctx) => $ctx['by_user_id'] === $super->id && $ctx['target'] === 'qa-test-admin-a'
        ));

        $this->get('/dashboard')->assertOk()->assertSee('data-qa-banner', false)
            ->assertSee('qa-test-admin-a')->assertDontSee('data-qa-impersonate', false);
        // superadmin pages ต้องถูกกันตามสิทธิ์ของบัญชี QA
        $this->get('/users/permission')->assertRedirect(route('users.notpermission'));
        $this->get('/inventory_import')->assertRedirect(route('users.notpermission'));
    }

    public function test_qa_admin_only_sees_own_unit_assets(): void
    {
        $this->setupQa();
        $super = $this->makeUser(['user', 'admin', 'superadmin']);
        $real = $this->makeDepartment('REAL');
        $this->makeInventory($real, ['inv_name' => 'เครื่องของหน่วยจริง']);
        $qaUnit = Department::where('short_name', 'QATESTA')->first();
        $this->makeInventory($qaUnit, ['inv_name' => 'QA-TEST เครื่องหน่วย A']);

        $this->actingAs($super)->post(route('qa.impersonate', $this->qa('qa-test-admin-a')->id));
        $this->get('/inventorys_index')->assertOk()
            ->assertSee('QA-TEST เครื่องหน่วย A')->assertDontSee('เครื่องของหน่วยจริง');
    }

    public function test_user_level_pages_show_banner_with_leave_button(): void
    {
        $this->setupQa();
        $super = $this->makeUser(['user', 'admin', 'superadmin']);
        $inv = $this->makeInventory($this->makeDepartment('AAA'));

        $this->actingAs($super)->post(route('qa.impersonate', $this->qa('qa-test-user')->id))
            ->assertRedirect('/inventory_search');
        $this->get('/inventory_search')->assertOk()->assertSee('data-qa-leave', false);
        $this->get('/inventory/' . $inv->id)->assertOk()->assertSee('data-qa-leave', false);
        $this->get('/dashboard')->assertRedirect(route('users.notpermission'));
    }

    public function test_norole_account_lands_on_not_permission_page(): void
    {
        $this->setupQa();
        $super = $this->makeUser(['user', 'admin', 'superadmin']);
        $this->actingAs($super)->post(route('qa.impersonate', $this->qa('qa-test-norole')->id))
            ->assertRedirect('/404notpermission');
        $this->get('/inventory_search')->assertRedirect(route('users.notpermission'));
    }

    public function test_leave_restores_superadmin_and_names(): void
    {
        $this->setupQa();
        $super = $this->makeUser(['user', 'admin', 'superadmin']);

        $this->actingAs($super)->withSession(['user_fname' => 'พี่', 'user_rank' => 'น.ท.'])
            ->post(route('qa.impersonate', $this->qa('qa-test-admin-b')->id));
        $this->post(route('qa.leave'))->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($super);
        $this->assertFalse(session()->has(QaAccounts::SESSION_KEY));
        $this->assertSame('พี่', session('user_fname'));
        $this->get('/users/permission')->assertOk();
    }

    public function test_cannot_impersonate_real_or_half_marked_accounts(): void
    {
        $this->setupQa();
        $super = $this->makeUser(['user', 'admin', 'superadmin']);
        $real = $this->makeUser(['user', 'admin'], 'somchai');
        $markerOnly = $this->makeUser(['user', 'qa-account'], 'somsri');      // มี role แต่ชื่อไม่ใช่ qa-test-
        $nameOnly = $this->makeUser(['user', 'admin'], 'qa-test-fake');       // ชื่อตรงแต่ไม่มี role
        $otherSuper = $this->makeUser(['user', 'admin', 'superadmin'], 'boss');

        foreach ([$real, $markerOnly, $nameOnly, $otherSuper] as $target) {
            $this->actingAs($super)->post(route('qa.impersonate', $target->id))->assertForbidden();
            $this->assertAuthenticatedAs($super);
        }
    }

    public function test_non_superadmin_cannot_impersonate(): void
    {
        $this->setupQa();
        $admin = $this->makeUser(['user', 'admin']);
        $target = $this->qa('qa-test-user');

        $this->actingAs($admin)->post(route('qa.impersonate', $target->id))
            ->assertRedirect(route('users.notpermission'));
        $this->assertAuthenticatedAs($admin);

        auth()->logout();
        $this->post(route('qa.impersonate', $target->id))->assertRedirect();
        $this->assertGuest();
    }

    public function test_cannot_chain_impersonation_and_leave_needs_session_marker(): void
    {
        $this->setupQa();
        $super = $this->makeUser(['user', 'admin', 'superadmin']);

        // ไม่มี session สวมสิทธิ์ → leave ไม่ได้ (กันบัญชี QA ปลอมตัวกลับเป็น superadmin)
        $this->actingAs($this->qa('qa-test-admin-a'))->post(route('qa.leave'))->assertForbidden();

        $this->actingAs($super)->post(route('qa.impersonate', $this->qa('qa-test-admin-a')->id));
        $this->post(route('qa.impersonate', $this->qa('qa-test-user')->id))
            ->assertRedirect(route('users.notpermission'));
        $this->assertAuthenticatedAs($this->qa('qa-test-admin-a'));
    }

    public function test_leave_logs_out_if_owner_lost_superadmin(): void
    {
        $this->setupQa();
        $super = $this->makeUser(['user', 'admin', 'superadmin']);
        $this->actingAs($super)->post(route('qa.impersonate', $this->qa('qa-test-admin-a')->id));

        $super->removeRole('superadmin');
        $this->post(route('qa.leave'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_disabled_by_config(): void
    {
        $this->setupQa();
        config(['medfix.qa_impersonate' => false]);
        $super = $this->makeUser(['user', 'admin', 'superadmin']);

        $this->actingAs($super)->get('/dashboard')->assertDontSee('data-qa-impersonate', false);
        $this->actingAs($super)->post(route('qa.impersonate', $this->qa('qa-test-user')->id))->assertNotFound();
    }

    public function test_reserved_username_cannot_log_in_directly(): void
    {
        $this->setupQa();
        $this->from('/login')->post('/login', ['username' => 'qa-test-admin-a@rtaf.mi.th', 'password' => 'whatever'])
            ->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_teardown_refuses_while_test_data_left_then_cleans_everything(): void
    {
        $this->setupQa();
        $inv = $this->makeInventory(Department::where('short_name', 'QATESTA')->first(), ['inv_name' => 'QA-TEST X']);

        $this->artisan('medfix:qa', ['action' => 'teardown'])->assertFailed();
        $this->assertSame(count(QaAccounts::ACCOUNTS), User::where('username', 'like', 'qa-test-%')->count());

        $inv->delete();
        $this->artisan('medfix:qa', ['action' => 'teardown'])->assertSuccessful();
        $this->assertSame(0, User::where('username', 'like', 'qa-test-%')->count());
        $this->assertSame(0, Department::whereIn('short_name', ['QATESTA', 'QATESTB'])->count());
        $this->assertFalse(Role::where('name', 'qa-account')->exists());
        $this->assertTrue(QaAccounts::accounts()->isEmpty());
    }

    public function test_status_reports_leftovers(): void
    {
        $this->setupQa();
        $this->makeProject('QA-TEST โครงการ');
        $this->artisan('medfix:qa', ['action' => 'status'])
            ->expectsOutputToContain('ยังมีข้อมูลทดสอบค้าง 1 รายการ')
            ->assertSuccessful();
    }
}
