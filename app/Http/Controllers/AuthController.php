<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * การเข้าสู่ระบบ MEDFIX+ — ยืนยันตัวตนสองขั้น (MFA)
 *
 *   ขั้นที่ 1  username + รหัสผ่านอีเมล ทอ.                          → API ทอ.
 *   ขั้นที่ 2  รหัส 6 หลักจาก Google Authenticator (swc-authenticator) → API ทอ. ตัวเดิม
 *
 * API ของ ทอ. (/api/v2/mfa/login) รับ "รหัสผ่าน หรือ OTP" ในช่อง pass
 * ตัวใดตัวหนึ่งก็ผ่าน จึงยังไม่ใช่ MFA — ฝั่งเราจึงบังคับให้ผ่านทั้งสองอย่างตามลำดับ
 * และไม่ยอมให้ใช้ OTP แทนรหัสผ่านในขั้นที่ 1
 *
 * โหมดสำรองตอน API ล่ม และวิธีเปิด-ปิด → memory/fixes/mfa-api-bypass.md
 */
class AuthController extends Controller
{
    private const MFA_API_URL      = 'https://otp.rtaf.mi.th/api/v2/mfa/login';
    private const SESSION_PENDING  = 'mfa_pending';
    private const OTP_PENDING_TTL  = 300; // วินาทีที่ให้ทำขั้นที่ 2 ให้เสร็จหลังผ่านรหัสผ่าน
    private const OTP_MAX_ATTEMPTS = 5;   // ใส่ OTP ผิดได้กี่ครั้งต่อหนึ่งรอบ login
    private const OTP_REPLAY_TTL   = 90;  // จำรหัสที่ใช้แล้ว กันใช้ซ้ำ (TOTP 30 วิ + เผื่อเวลาเหลื่อม)
    private const OTP_IP_LIMIT     = 10;  // OTP ผิดรวมต่อ IP ภายใน 15 นาที
    private const PASSWORD_LIMIT   = 5;   // รหัสผ่านผิดได้กี่ครั้ง ต่อ username + IP
    private const PASSWORD_DECAY   = 900; // ล็อก 15 นาทีหลังผิดครบ

    public function showLogin()
    {
        if (session()->has('token')) {
            return redirect()->route('dashboard');
        }else{
            return view('auth.login');
        }
    }

    // ==========================================================
    // ขั้นที่ 1 — username + รหัสผ่าน
    // ==========================================================
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string|max:255',
            'password' => 'required|string',
        ]);

        $cleanedUsername = $this->cleanUsername($request->username);

        // 2.12.5: ชื่อ qa-test-* สงวนไว้ให้บัญชีทดสอบ — เข้าได้ทางสวมสิทธิ์ของ superadmin เท่านั้น
        if (\App\Support\QaAccounts::isReservedUsername($cleanedUsername)) {
            Log::notice('Login refused: reserved QA username', ['ip' => $request->ip(), 'username' => $cleanedUsername]);
            return redirect()->route('login')->with('error', 'ชื่อผู้ใช้นี้สงวนไว้สำหรับทดสอบระบบ เข้าสู่ระบบโดยตรงไม่ได้');
        }

        // ======================================================
        // BYPASS MODE — โหมดสำรองตอน API otp.rtaf.mi.th ล่ม
        //
        // เปิด/ปิดที่ .env  →  BYPASS_MFA_API=true|false
        // รหัสผ่านสำรองที่ .env  →  BYPASS_MFA_PASSWORD_HASH=<bcrypt hash>
        //
        // เงื่อนไขการเข้า ต้องครบทั้ง 3 ข้อ
        //   1. ผู้ใช้ต้องมีอยู่ใน DB อยู่แล้ว
        //   2. ผู้ใช้ต้องมี role 'superadmin'
        //   3. ต้องใส่รหัสผ่านสำรองให้ถูกต้อง
        //
        // โหมดนี้ข้ามขั้นที่ 2 (OTP) เพราะตอน API ล่มก็ตรวจ OTP ไม่ได้
        // ปิดกลับทันทีที่ API กลับมาปกติ → ดู memory/fixes/mfa-api-bypass.md
        // ======================================================
        if (config('app.bypass_mfa_api')) {
            $throttleKey = 'bypass-login:' . $request->ip();

            if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
                $seconds = RateLimiter::availableIn($throttleKey);
                Log::warning('Bypass login throttled', [
                    'ip'       => $request->ip(),
                    'username' => $cleanedUsername,
                ]);
                return redirect()->route('login')->with(
                    'error',
                    'พยายามเข้าสู่ระบบบ่อยเกินไป กรุณารออีก ' . $seconds . ' วินาที'
                );
            }

            $hash = (string) config('app.bypass_mfa_password_hash');
            $user = User::where('username', $cleanedUsername)->first();

            $passwordOk   = $hash !== '' && Hash::check($request->password, $hash);
            $isSuperadmin = $user !== null && $user->hasRole('superadmin');

            if (!$passwordOk || !$isSuperadmin) {
                RateLimiter::hit($throttleKey, 900);
                Log::warning('Bypass login denied', [
                    'ip'            => $request->ip(),
                    'username'      => $cleanedUsername,
                    'user_found'    => $user !== null,
                    'is_superadmin' => $isSuperadmin,
                    'password_ok'   => $passwordOk,
                ]);
                return redirect()->route('login')->with(
                    'error',
                    'เข้าสู่ระบบไม่สำเร็จ ขณะนี้ระบบยืนยันตัวตนขัดข้อง เปิดให้เฉพาะผู้ดูแลระบบเท่านั้น'
                );
            }

            RateLimiter::clear($throttleKey);

            Log::info('Bypass login success', [
                'ip'       => $request->ip(),
                'username' => $cleanedUsername,
            ]);

            return $this->finishLogin($request, $user, [
                'rank'  => $user->rank,
                'fname' => $user->fname,
                'lname' => $user->lname,
            ], 'เข้าสู่ระบบสำเร็จ (โหมดสำรอง)');
        }
        // ======================================================
        // END BYPASS MODE
        // ======================================================

        // API ทอ. รับ OTP แทนรหัสผ่านได้ ถ้าปล่อยเลข 6 หลักผ่านขั้นนี้
        // คนที่ถือมือถืออย่างเดียวจะผ่านได้ทั้งสองขั้นโดยไม่ต้องรู้รหัสผ่าน
        if ($this->looksLikeOtp($request->password)) {
            Log::notice('MFA step 1 refused: OTP entered as password', [
                'ip'       => $request->ip(),
                'username' => $cleanedUsername,
            ]);
            return redirect()->route('login')->with(
                'error',
                'กรุณากรอกรหัสผ่านอีเมล ทอ. — รหัส 6 หลักจาก Authenticator ให้กรอกในขั้นตอนถัดไป'
            );
        }

        // จำกัดการเดารหัสผ่าน: ผิดครบ 5 ครั้ง (ต่อ username + IP) ล็อก 15 นาที
        // นับคู่ username + IP เพื่อให้คนอื่นจากเครื่องอื่นมาล็อกบัญชีเราไม่ได้ และคนในวง NAT เดียวกันไม่โดนล็อกไปด้วย
        $passwordKey = 'mfa-pass:' . hash('sha256', strtolower($cleanedUsername) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($passwordKey, self::PASSWORD_LIMIT)) {
            $minutes = (int) ceil(RateLimiter::availableIn($passwordKey) / 60);
            Log::warning('MFA step 1 throttled', [
                'ip'       => $request->ip(),
                'username' => $cleanedUsername,
            ]);
            return redirect()->route('login')->with(
                'error',
                'กรอกรหัสผ่านผิดครบ ' . self::PASSWORD_LIMIT . ' ครั้ง กรุณารออีก ' . $minutes . ' นาทีแล้วลองใหม่'
            );
        }

        $result = $this->callMfaApi($cleanedUsername, $request->password);

        if ($result['status'] !== 'ok') {
            if ($result['status'] === 'rejected') {
                // นับเฉพาะรหัสผิด — API ล่ม/ขัดข้องไม่ใช่ความผิดของผู้ใช้
                RateLimiter::hit($passwordKey, self::PASSWORD_DECAY);
                Log::warning('MFA step 1 failed (password)', [
                    'ip'       => $request->ip(),
                    'username' => $cleanedUsername,
                    'attempt'  => RateLimiter::attempts($passwordKey),
                ]);
            }
            return redirect()->route('login')->with('error', $this->apiErrorMessage($result['status']));
        }

        RateLimiter::clear($passwordKey);

        // ผ่านรหัสผ่านแล้ว แต่ยังไม่ให้เข้าระบบ — เก็บสถานะรอ OTP ไว้ใน session
        // ไม่เก็บรหัสผ่านหรือ token ของ ทอ. ไว้ใน session
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_PENDING, [
            'username' => $cleanedUsername,
            'profile'  => $this->profileFrom($result['data']),
            'expires'  => now()->addSeconds(self::OTP_PENDING_TTL)->timestamp,
            'attempts' => 0,
        ]);

        Log::info('MFA step 1 passed (password)', [
            'ip'       => $request->ip(),
            'username' => $cleanedUsername,
        ]);

        return redirect()->route('otp.show');
    }

    // ==========================================================
    // ขั้นที่ 2 — รหัส OTP 6 หลัก
    // ==========================================================
    public function showOtp(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $pending = $this->pending($request);

        if (!$pending) {
            return redirect()->route('login')->with(
                'error',
                'กรุณาเข้าสู่ระบบด้วยรหัสผ่านก่อน หรือหมดเวลายืนยันตัวตนแล้ว'
            );
        }

        return view('auth.otp', [
            'profile'      => $pending['profile'],
            'secondsLeft'  => max(0, $pending['expires'] - now()->timestamp),
            'attemptsLeft' => self::OTP_MAX_ATTEMPTS - $pending['attempts'],
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $pending = $this->pending($request);

        if (!$pending) {
            return redirect()->route('login')->with(
                'error',
                'หมดเวลายืนยันตัวตน กรุณาเข้าสู่ระบบใหม่อีกครั้ง'
            );
        }

        $username = $pending['username'];
        $ipKey    = 'mfa-otp:' . $request->ip();

        if (RateLimiter::tooManyAttempts($ipKey, self::OTP_IP_LIMIT)) {
            $request->session()->forget(self::SESSION_PENDING);
            Log::warning('MFA step 2 throttled', [
                'ip'       => $request->ip(),
                'username' => $username,
            ]);
            return redirect()->route('login')->with(
                'error',
                'ยืนยันตัวตนผิดพลาดบ่อยเกินไป กรุณารออีก ' . RateLimiter::availableIn($ipKey) . ' วินาทีแล้วเข้าสู่ระบบใหม่'
            );
        }

        // ตัดช่องว่างออก เผื่อพิมพ์ตามที่แอปแสดง เช่น "846 361"
        $code = preg_replace('/\D/', '', (string) $request->input('otp'));

        if (!$this->looksLikeOtp($code)) {
            // รูปแบบผิด ไม่นับเป็นความพยายาม
            return redirect()->route('otp.show')->with('error', 'กรุณากรอกรหัส 6 หลักจากแอป Authenticator');
        }

        // กันการใช้รหัสเดิมซ้ำภายในอายุของรหัส
        $replayKey = 'mfa-otp-used:' . hash('sha256', strtolower($username) . '|' . $code);

        if (Cache::has($replayKey)) {
            return $this->otpFailed(
                $request, $pending, $ipKey,
                'รหัสนี้ถูกใช้ไปแล้ว กรุณารอรหัสชุดถัดไปในแอป Authenticator',
                'replay'
            );
        }

        $result = $this->callMfaApi($username, $code);

        if ($result['status'] === 'unreachable' || $result['status'] === 'error') {
            // ไม่ใช่ความผิดของผู้ใช้ ไม่นับเป็นความพยายาม
            return redirect()->route('otp.show')->with('error', $this->apiErrorMessage($result['status']));
        }

        if ($result['status'] !== 'ok') {
            return $this->otpFailed($request, $pending, $ipKey, 'รหัส OTP ไม่ถูกต้องหรือหมดอายุแล้ว', 'rejected');
        }

        // API ต้องยืนยันผู้ใช้คนเดียวกับขั้นที่ 1
        $apiUser = $this->cleanUsername((string) ($result['data']['user'] ?? $username));

        if (strcasecmp($apiUser, $username) !== 0) {
            $request->session()->forget(self::SESSION_PENDING);
            Log::alert('MFA step 2 user mismatch', [
                'ip'          => $request->ip(),
                'username'    => $username,
                'api_user'    => $apiUser,
            ]);
            return redirect()->route('login')->with(
                'error',
                'การยืนยันตัวตนไม่สอดคล้องกัน กรุณาเข้าสู่ระบบใหม่อีกครั้ง'
            );
        }

        Cache::put($replayKey, true, self::OTP_REPLAY_TTL);
        RateLimiter::clear($ipKey);

        $user = $this->findOrCreateUser($username, $pending['profile']);

        Log::info('MFA step 2 passed (OTP) — login success', [
            'ip'       => $request->ip(),
            'username' => $username,
        ]);

        return $this->finishLogin($request, $user, $pending['profile'], 'เข้าสู่ระบบสำเร็จ');
    }

    public function cancelOtp(Request $request)
    {
        $request->session()->forget(self::SESSION_PENDING);

        return redirect()->route('login')->with('success', 'ยกเลิกการเข้าสู่ระบบแล้ว');
    }

    // ==========================================================
    // ออกจากระบบ
    // ==========================================================
    public function logout(Request $request)
    {

        $user = $request->user();
        //dd($user);
        // ลบ token ที่ใช้งานอยู่
        if ($user) {
            $user->tokens()->delete(); // ลบทั้งหมด หรือใช้
            //$user->currentAccessToken()->delete(); สำหรับลบเฉพาะ token ปัจจุบัน
        }

        // ลบ token จาก session
        $request->session()->forget('token');

        // ออกจากระบบผู้ใช้
        Auth::guard('web')->logout();

        // ล้าง session และสร้าง CSRF token ใหม่
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been logged out.');
    }


    public function user(Request $request)
    {
        // โค้ดเดิมจากตัวอย่าง (URL ยังเป็นค่าตัวอย่าง และไม่มี route เรียกใช้) — เปลี่ยนเป็น Http ของ Laravel เพราะเลิก import Guzzle แล้ว
        return Http::withToken((string) $request->bearerToken())
            ->get('https://your-api-url/api/user')
            ->body();
    }

    // ==========================================================
    // ตัวช่วย
    // ==========================================================

    /**
     * เรียก API ยืนยันตัวตนของ ทอ. — ช่อง pass รับได้ทั้งรหัสผ่านและ OTP
     *
     * @return array{status: 'ok'|'rejected'|'unreachable'|'error', data?: array}
     */
    private function callMfaApi(string $username, string $secret): array
    {
        // ใช้ Http ของ Laravel (แทน Guzzle ตรง ๆ) เพื่อให้เทสต์จำลอง API ทอ. ด้วย Http::fake() ได้
        try {
            $response = Http::timeout(15)
                ->connectTimeout(10)
                ->acceptJson()
                ->post(self::MFA_API_URL, [
                    'user' => $username,
                    'pass' => $secret,
                ]);
        } catch (ConnectionException $e) {
            // API ล่ม / ติดต่อไม่ได้ (ดู memory/fixes/mfa-api-bypass.md)
            Log::error('MFA API unreachable: ' . $e->getMessage());
            return ['status' => 'unreachable'];
        } catch (\Throwable $e) {
            Log::error('MFA API unexpected error: ' . $e->getMessage());
            return ['status' => 'error'];
        }

        if ($response->serverError()) {
            // ฝั่ง ทอ. ตอบ 5xx — ไม่ใช่ความผิดของผู้ใช้
            Log::error('MFA API server error: HTTP ' . $response->status());
            return ['status' => 'error'];
        }

        if (!$response->successful()) {
            // 4xx เช่น รหัสผ่านหรือ OTP ไม่ถูกต้อง
            Log::warning('MFA API rejected user ' . $username . ': HTTP ' . $response->status());
            return ['status' => 'rejected'];
        }

        $data = $response->json();

        if (!is_array($data) || empty($data['token'])) {
            return ['status' => 'rejected'];
        }

        return ['status' => 'ok', 'data' => $data];
    }

    private function apiErrorMessage(string $status): string
    {
        return match ($status) {
            'unreachable' => 'ไม่สามารถติดต่อระบบยืนยันตัวตน (otp.rtaf.mi.th) ได้ในขณะนี้ กรุณาลองใหม่อีกครั้งหรือติดต่อผู้ดูแลระบบ',
            'rejected'    => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง',
            default       => 'เกิดข้อผิดพลาดในการเข้าสู่ระบบ กรุณาลองใหม่อีกครั้ง',
        };
    }

    /** ใส่ OTP ผิด — นับครั้ง ครบแล้วยกเลิกรอบนี้กลับไปหน้า login */
    private function otpFailed(Request $request, array $pending, string $ipKey, string $message, string $reason)
    {
        RateLimiter::hit($ipKey, 900);
        $pending['attempts']++;

        Log::warning('MFA step 2 failed', [
            'ip'       => $request->ip(),
            'username' => $pending['username'],
            'reason'   => $reason,
            'attempt'  => $pending['attempts'],
        ]);

        if ($pending['attempts'] >= self::OTP_MAX_ATTEMPTS) {
            $request->session()->forget(self::SESSION_PENDING);
            return redirect()->route('login')->with(
                'error',
                'กรอกรหัส OTP ผิดครบ ' . self::OTP_MAX_ATTEMPTS . ' ครั้ง กรุณาเข้าสู่ระบบใหม่อีกครั้ง'
            );
        }

        $request->session()->put(self::SESSION_PENDING, $pending);
        $left = self::OTP_MAX_ATTEMPTS - $pending['attempts'];

        return redirect()->route('otp.show')->with('error', $message . ' (กรอกได้อีก ' . $left . ' ครั้ง)');
    }

    /** สถานะรอ OTP ที่ยังไม่หมดอายุ หรือ null */
    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get(self::SESSION_PENDING);

        if (!is_array($pending) || empty($pending['username'])) {
            return null;
        }

        if (($pending['expires'] ?? 0) < now()->timestamp) {
            $request->session()->forget(self::SESSION_PENDING);
            return null;
        }

        return $pending;
    }

    /** เข้าสู่ระบบจริง — ใช้ทั้งหลังผ่าน OTP และโหมดสำรอง */
    private function finishLogin(Request $request, User $user, array $profile, string $message)
    {
        $abilities    = ['view-dashboard', 'edit-profile'];
        $sanctumToken = $user->createToken('token-name', $abilities)->plainTextToken;

        $request->session()->forget(self::SESSION_PENDING);

        session([
            'token'      => $sanctumToken,
            'user_rank'  => $profile['rank']  ?? $user->rank,
            'user_fname' => $profile['fname'] ?? $user->fname,
            'user_lname' => $profile['lname'] ?? $user->lname,
        ]);

        Auth::login($user);

        // ป้องกัน session fixation
        $request->session()->regenerate();

        toast($message, 'success');
        return redirect()->intended('/dashboard');
    }

    /** ผู้ใช้ที่เคยเข้าแล้วใช้ของเดิม ครั้งแรกสร้างใหม่ด้วย role user */
    private function findOrCreateUser(string $username, array $profile): User
    {
        $user = User::where('username', $username)->first();

        if ($user) {
            return $user;
        }

        $user = User::create([
            'username' => $username,
            'rank'     => $profile['rank'],
            'fname'    => $profile['fname'],
            'lname'    => $profile['lname'],
            'position' => $profile['position'],
            'orgname'  => $profile['orgname'],
        ]);
        $user->syncRoles(['user']);

        return $user;
    }

    private function profileFrom(array $data): array
    {
        return [
            'rank'     => $data['rank'] ?? null,
            'fname'    => $data['fname'] ?? null,
            'lname'    => $data['lname'] ?? null,
            'position' => $data['user_position'] ?? null,
            'orgname'  => $data['user_orgname'] ?? null,
        ];
    }

    /** ตัดส่วนหลัง @ ออก — ใส่ได้ทั้ง somchai และ somchai@rtaf.mi.th */
    private function cleanUsername(string $username): string
    {
        $username = trim($username);
        return strstr($username, '@', true) ?: $username;
    }

    /**
     * เป็นรหัส 6 หลักหรือไม่ — ตัดช่องว่างทุกชนิดออกก่อนเช็ค
     * (รวมช่องว่างที่มองไม่เห็น) กันการเลี่ยงด้วย " 846361" หรือ "846361 "
     * เพราะ Laravel ไม่ตัดช่องว่างในช่อง password และ API อาจตัดให้เอง
     */
    private function looksLikeOtp(string $value): bool
    {
        $compact = (string) preg_replace('/[\s\x{00A0}\x{200B}-\x{200D}\x{2060}\x{FEFF}]+/u', '', $value);

        return preg_match('/^[0-9]{6}\z/', $compact) === 1;
    }
}
