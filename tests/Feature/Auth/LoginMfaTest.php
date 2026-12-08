<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * อุซางิ — ล็อกอิน 2 ขั้น (รหัสผ่าน ทอ. → OTP) + โหมดสำรอง
 * API ทอ. ถูกจำลองด้วย Http::fake ทั้งหมด ไม่มีการยิงออกนอกเครื่อง
 * รหัสผ่าน/OTP ในไฟล์นี้เป็นค่าสมมติทั้งหมด
 */
class LoginMfaTest extends TestCase
{
    use MedfixDatabase;

    private const API = 'otp.rtaf.mi.th/*';
    private const FAKE_PASSWORD = 'fake-Passw0rd!';

    private function apiOk(string $user = 'somchai.t'): array
    {
        return [
            'token' => 'fake-rtaf-token',
            'user' => $user,
            'rank' => 'น.ท.',
            'fname' => 'สมชาย',
            'lname' => 'ทดสอบ',
            'user_position' => 'นายทหาร',
            'user_orgname' => 'กองทดสอบ',
        ];
    }

    private function passStep1(string $username = 'somchai.t'): void
    {
        $this->post('/login', ['username' => $username, 'password' => self::FAKE_PASSWORD])
            ->assertRedirect(route('otp.show'));
    }

    // ---------- ขั้นที่ 1 ----------

    public function test_login_page_loads(): void
    {
        $this->get('/login')->assertOk()->assertSee('name="password"', false);
    }

    /** อุซางิ — มีสถานะโหลดตอนรอระบบ ทอ. ตรวจรหัสผ่าน (กันเข้าใจว่าค้าง/กดซ้ำ) */
    public function test_login_page_has_loading_state(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('id="loginLoading"', false)
            ->assertSee('กำลังตรวจสอบบัญชีกับระบบ ทอ.')
            ->assertSee('id="loginSubmit"', false);
    }

    public function test_correct_password_goes_to_otp_step_without_logging_in(): void
    {
        Http::fake([self::API => Http::response($this->apiOk(), 200)]);

        $this->post('/login', ['username' => 'somchai.t@rtaf.mi.th', 'password' => self::FAKE_PASSWORD])
            ->assertRedirect(route('otp.show'));

        $this->assertGuest();
        $pending = session('mfa_pending');
        $this->assertSame('somchai.t', $pending['username'], 'ตัด @rtaf.mi.th ออก');
        $this->assertStringNotContainsString(self::FAKE_PASSWORD, json_encode(session()->all()), 'ห้ามเก็บรหัสผ่านใน session');
        $this->assertNull(session('token'));

        Http::assertSent(fn (HttpRequest $r) => $r->url() === 'https://otp.rtaf.mi.th/api/v2/mfa/login'
            && $r['user'] === 'somchai.t' && $r['pass'] === self::FAKE_PASSWORD);
    }

    public function test_wrong_password_is_rejected(): void
    {
        Http::fake([self::API => Http::response(['message' => 'invalid'], 401)]);

        $this->post('/login', ['username' => 'somchai.t', 'password' => 'wrong'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');

        $this->assertGuest();
        $this->assertNull(session('mfa_pending'));
    }

    public function test_api_200_without_token_is_rejected(): void
    {
        Http::fake([self::API => Http::response(['status' => 'fail'], 200)]);

        $this->post('/login', ['username' => 'somchai.t', 'password' => self::FAKE_PASSWORD])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
        $this->assertNull(session('mfa_pending'));
    }

    public function test_api_down_shows_unreachable_message(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('down'));

        $this->post('/login', ['username' => 'somchai.t', 'password' => self::FAKE_PASSWORD])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'ไม่สามารถติดต่อระบบยืนยันตัวตน'));
        $this->assertGuest();
    }

    public function test_api_server_error_shows_generic_message(): void
    {
        Http::fake([self::API => Http::response('oops', 502)]);

        $this->post('/login', ['username' => 'somchai.t', 'password' => self::FAKE_PASSWORD])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'เกิดข้อผิดพลาดในการเข้าสู่ระบบ'));
    }

    /** @dataProvider otpLookingPasswords */
    public function test_otp_typed_as_password_is_refused_before_calling_api(string $password): void
    {
        Http::fake();

        $this->post('/login', ['username' => 'somchai.t', 'password' => $password])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'รหัส 6 หลักจาก Authenticator'));

        Http::assertNothingSent();
        $this->assertNull(session('mfa_pending'));
    }

    public static function otpLookingPasswords(): array
    {
        return [
            'plain' => ['846361'],
            'leading space' => [' 846361'],
            'trailing space' => ['846361 '],
            'inner spaces' => ['846 361'],
            'nbsp' => ["846\u{00A0}361"],
            'zero width' => ["846\u{200B}361"],
            'tab newline' => ["\t846361\n"],
        ];
    }

    public function test_six_digits_inside_longer_password_is_allowed(): void
    {
        Http::fake([self::API => Http::response($this->apiOk(), 200)]);

        $this->post('/login', ['username' => 'somchai.t', 'password' => 'a846361'])
            ->assertRedirect(route('otp.show'));
    }

    public function test_missing_fields_fail_validation(): void
    {
        Http::fake();
        $this->post('/login', ['username' => '', 'password' => ''])->assertSessionHasErrors(['username', 'password']);
        Http::assertNothingSent();
    }

    // ---------- จำกัดการลองรหัสผ่าน (5 ครั้ง / 15 นาที ต่อ username + IP) ----------

    private function wrongPassword(string $username, int $times): void
    {
        for ($i = 0; $i < $times; $i++) {
            $this->post('/login', ['username' => $username, 'password' => 'wrong-' . $i]);
        }
    }

    public function test_sixth_wrong_password_is_blocked_without_calling_api(): void
    {
        Http::fake([self::API => Http::response(['message' => 'invalid'], 401)]);

        $this->wrongPassword('somchai.t', 5);
        $this->post('/login', ['username' => 'somchai.t', 'password' => self::FAKE_PASSWORD])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'ผิดครบ 5 ครั้ง') && str_contains($m, '15 นาที'));

        Http::assertSentCount(5);
    }

    public function test_lock_is_per_username_so_others_on_same_network_can_still_login(): void
    {
        Http::fake([self::API => Http::sequence()
            ->push(['message' => 'invalid'], 401)->push(['message' => 'invalid'], 401)->push(['message' => 'invalid'], 401)
            ->push(['message' => 'invalid'], 401)->push(['message' => 'invalid'], 401)
            ->push($this->apiOk('other.user'))]);

        $this->wrongPassword('somchai.t', 5);
        $this->post('/login', ['username' => 'other.user', 'password' => self::FAKE_PASSWORD])
            ->assertRedirect(route('otp.show'));
    }

    public function test_lock_expires_after_fifteen_minutes(): void
    {
        Http::fake([self::API => Http::sequence()
            ->push([], 401)->push([], 401)->push([], 401)->push([], 401)->push([], 401)
            ->push($this->apiOk())]);

        $this->wrongPassword('somchai.t', 5);
        $this->travel(901)->seconds();

        $this->post('/login', ['username' => 'somchai.t', 'password' => self::FAKE_PASSWORD])
            ->assertRedirect(route('otp.show'));
    }

    public function test_correct_password_resets_the_counter(): void
    {
        Http::fake([self::API => Http::sequence()
            ->push([], 401)->push([], 401)->push([], 401)->push([], 401)
            ->push($this->apiOk())
            ->whenEmpty(Http::response([], 401))]);

        $this->wrongPassword('somchai.t', 4);
        $this->passStep1();                       // ถูก → ล้างตัวนับ
        $this->post('/login/otp/cancel');
        $this->wrongPassword('somchai.t', 4);     // ผิดอีก 4 ยังไม่ถูกล็อก

        $this->post('/login', ['username' => 'somchai.t', 'password' => 'wrong-again'])
            ->assertSessionHas('error', 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
    }

    public function test_api_down_does_not_count_toward_lock(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('down'));

        $this->wrongPassword('somchai.t', 7);

        $this->post('/login', ['username' => 'somchai.t', 'password' => self::FAKE_PASSWORD])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'ไม่สามารถติดต่อระบบยืนยันตัวตน'));
    }

    // ---------- ข้ามขั้น ----------

    public function test_cannot_open_otp_page_without_passing_password(): void
    {
        $this->get('/login/otp')->assertRedirect(route('login'));
    }

    public function test_cannot_submit_otp_without_passing_password(): void
    {
        Http::fake();
        $this->post('/login/otp', ['otp' => '123456'])->assertRedirect(route('login'));
        Http::assertNothingSent();
        $this->assertGuest();
    }

    public function test_guest_cannot_open_protected_pages(): void
    {
        foreach (['/dashboard', '/inventory_search', '/inventorys_index', '/medfix', '/users/permission'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    // ---------- ขั้นที่ 2 ----------

    public function test_full_two_step_login_creates_user_with_role_user(): void
    {
        Http::fake([self::API => Http::sequence()
            ->push($this->apiOk(), 200)    // ขั้นที่ 1
            ->push($this->apiOk(), 200)]); // ขั้นที่ 2

        $this->passStep1();
        $this->get('/login/otp')->assertOk()->assertSee('สมชาย');

        $this->post('/login/otp', ['otp' => '846 361'])->assertRedirect('/dashboard');

        $user = User::where('username', 'somchai.t')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('user'));
        $this->assertFalse($user->hasRole('admin'));
        $this->assertNotNull(session('token'));
        $this->assertNull(session('mfa_pending'));

        Http::assertSentCount(2);
        Http::assertSent(fn (HttpRequest $r) => $r['pass'] === '846361'); // ตัดช่องว่างก่อนส่ง
    }

    public function test_existing_admin_keeps_roles_after_login(): void
    {
        $admin = $this->makeUser(['admin', 'user'], 'somchai.t');
        Http::fake([self::API => Http::sequence()->push($this->apiOk())->push($this->apiOk())]);

        $this->passStep1();
        $this->post('/login/otp', ['otp' => '111111']);

        $this->assertAuthenticatedAs($admin);
        $this->assertTrue($admin->fresh()->hasRole('admin'));
    }

    public function test_session_id_changes_after_login(): void
    {
        Http::fake([self::API => Http::sequence()->push($this->apiOk())->push($this->apiOk())]);
        $this->get('/login');
        $before = session()->getId();

        $this->passStep1();
        $mid = session()->getId();
        $this->post('/login/otp', ['otp' => '222222']);

        $this->assertNotSame($before, $mid);
        $this->assertNotSame($mid, session()->getId());
    }

    public function test_wrong_otp_counts_down_then_cancels_after_five(): void
    {
        Http::fake([self::API => Http::sequence()
            ->push($this->apiOk())
            ->whenEmpty(Http::response(['message' => 'bad otp'], 401))]);

        $this->passStep1();

        for ($i = 1; $i <= 4; $i++) {
            $this->post('/login/otp', ['otp' => sprintf('%06d', $i)])
                ->assertRedirect(route('otp.show'))
                ->assertSessionHas('error', fn ($m) => str_contains($m, 'กรอกได้อีก ' . (5 - $i) . ' ครั้ง'));
        }

        $this->post('/login/otp', ['otp' => '000005'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'ผิดครบ 5 ครั้ง'));

        $this->assertNull(session('mfa_pending'));
        $this->assertGuest();
        $this->get('/login/otp')->assertRedirect(route('login'));
    }

    public function test_bad_otp_format_is_not_counted_and_not_sent(): void
    {
        Http::fake([self::API => Http::response($this->apiOk())]);
        $this->passStep1();

        foreach (['abc', '12345', '1234567', ''] as $bad) {
            $this->post('/login/otp', ['otp' => $bad])->assertRedirect(route('otp.show'));
        }

        Http::assertSentCount(1); // แค่ขั้นที่ 1
        $this->assertSame(0, session('mfa_pending')['attempts']);
    }

    public function test_otp_api_down_is_not_counted_as_attempt(): void
    {
        $calls = 0;
        Http::fake(function () use (&$calls) {
            $calls++;
            if ($calls === 1) {
                return Http::response($this->apiOk());
            }
            throw new \Illuminate\Http\Client\ConnectionException('down');
        });

        $this->passStep1();
        $this->post('/login/otp', ['otp' => '333333'])
            ->assertRedirect(route('otp.show'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'ไม่สามารถติดต่อระบบยืนยันตัวตน'));

        $this->assertSame(0, session('mfa_pending')['attempts']);
        $this->assertGuest();
    }

    public function test_used_otp_cannot_be_replayed(): void
    {
        Http::fake([self::API => Http::response($this->apiOk())]);

        $this->passStep1();
        $this->post('/login/otp', ['otp' => '444444'])->assertRedirect('/dashboard');
        $this->post('/logout');
        $this->app['auth']->forgetGuards(); // จำลองว่าคำขอถัดไปเป็นคำขอใหม่ (route logout สลับ guard เป็น sanctum)

        $this->passStep1();
        $this->post('/login/otp', ['otp' => '444444'])
            ->assertRedirect(route('otp.show'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'ถูกใช้ไปแล้ว'));

        $this->assertGuest();
        Http::assertSentCount(3); // ขั้น 1 + ขั้น 2 + ขั้น 1 (รหัสซ้ำไม่ถูกส่งไป API)
    }

    public function test_otp_confirmed_for_different_user_is_rejected(): void
    {
        Http::fake([self::API => Http::sequence()
            ->push($this->apiOk('somchai.t'))
            ->push($this->apiOk('someone.else'))]);

        $this->passStep1();
        $this->post('/login/otp', ['otp' => '555555'])->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNull(session('mfa_pending'));
        $this->assertDatabaseMissing('users', ['username' => 'someone.else']);
    }

    public function test_otp_step_expires_after_five_minutes(): void
    {
        Http::fake([self::API => Http::response($this->apiOk())]);
        $this->passStep1();

        $this->travel(301)->seconds();

        $this->post('/login/otp', ['otp' => '666666'])->assertRedirect(route('login'));
        Http::assertSentCount(1);
        $this->assertGuest();
    }

    public function test_cancel_clears_pending_step(): void
    {
        Http::fake([self::API => Http::response($this->apiOk())]);
        $this->passStep1();

        $this->post('/login/otp/cancel')->assertRedirect(route('login'));
        $this->get('/login/otp')->assertRedirect(route('login'));
    }

    public function test_logout_ends_session(): void
    {
        Http::fake([self::API => Http::response($this->apiOk())]);
        $this->passStep1();
        $this->post('/login/otp', ['otp' => '777777']);
        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect(route('login'));
        $this->app['auth']->forgetGuards();
        $this->assertGuest('web');
        $this->get('/inventory_search')->assertRedirect(route('login'));
    }

    // ---------- โหมดสำรอง (bypass) ----------

    private function enableBypass(): void
    {
        config([
            'app.bypass_mfa_api' => true,
            'app.bypass_mfa_password_hash' => Hash::make('fake-bypass-secret'),
        ]);
    }

    public function test_bypass_lets_superadmin_in_without_calling_api(): void
    {
        Http::fake();
        $this->enableBypass();
        $sa = $this->makeUser(['superadmin', 'admin'], 'boss.sa');

        $this->post('/login', ['username' => 'boss.sa', 'password' => 'fake-bypass-secret'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($sa);
        Http::assertNothingSent();
    }

    public function test_bypass_refuses_non_superadmin_even_with_correct_password(): void
    {
        Http::fake();
        $this->enableBypass();
        $this->makeUser(['admin', 'user'], 'admin.only');

        $this->post('/login', ['username' => 'admin.only', 'password' => 'fake-bypass-secret'])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_bypass_refuses_wrong_password_and_unknown_user(): void
    {
        $this->enableBypass();
        $this->makeUser(['superadmin'], 'boss.sa');

        $this->post('/login', ['username' => 'boss.sa', 'password' => 'guess'])->assertRedirect(route('login'));
        $this->post('/login', ['username' => 'nobody', 'password' => 'fake-bypass-secret'])->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['username' => 'nobody']);
    }

    public function test_bypass_with_empty_hash_lets_nobody_in(): void
    {
        config(['app.bypass_mfa_api' => true, 'app.bypass_mfa_password_hash' => '']);
        $this->makeUser(['superadmin'], 'boss.sa');

        $this->post('/login', ['username' => 'boss.sa', 'password' => ''])->assertSessionHasErrors('password');
        $this->post('/login', ['username' => 'boss.sa', 'password' => 'anything'])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_bypass_is_throttled_after_five_failures(): void
    {
        $this->enableBypass();
        $this->makeUser(['superadmin'], 'boss.sa');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => 'boss.sa', 'password' => 'guess' . $i]);
        }

        // ครั้งที่ 6 แม้รหัสถูกก็ยังถูกกัน
        $this->post('/login', ['username' => 'boss.sa', 'password' => 'fake-bypass-secret'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'บ่อยเกินไป'));
        $this->assertGuest();
    }
}
