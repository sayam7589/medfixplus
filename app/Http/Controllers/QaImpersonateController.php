<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\QaAccounts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * สวมสิทธิ์บัญชี QA (2.12.5) — ให้ทีมทดสอบทุก role บน production โดยไม่มีใครต้องพิมพ์รหัสผ่าน/OTP แทนกัน
 * superadmin → บัญชี QA เท่านั้น · บันทึก log ทุกครั้ง · กลับเป็นบัญชีเดิมได้ทุกหน้า
 */
class QaImpersonateController extends Controller
{
    public function start(Request $request, User $user)
    {
        abort_unless(QaAccounts::enabled(), 404);

        $actor = $request->user();
        abort_if(QaAccounts::impersonating(), 403, 'กำลังสวมสิทธิ์อยู่แล้ว กรุณากลับเป็นบัญชีเดิมก่อน');
        abort_unless($actor && $actor->hasRole('superadmin'), 403);
        if (!QaAccounts::isQa($user)) {
            logAccessDenied('qa-impersonate-target', ['target_id' => $user->id]);
            abort(403, 'สวมสิทธิ์ได้เฉพาะบัญชีทดสอบ QA');
        }

        $original = [
            'id'         => $actor->id,
            'user_rank'  => session('user_rank'),
            'user_fname' => session('user_fname'),
            'user_lname' => session('user_lname'),
        ];

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        session([
            QaAccounts::SESSION_KEY => $original,
            'user_rank'  => 'QA',
            'user_fname' => $user->username,
            'user_lname' => '(' . QaAccounts::label($user) . ')',
        ]);

        Log::info('QA_IMPERSONATE_START', [
            'by_user_id' => $actor->id,
            'by_username' => $actor->username,
            'target' => $user->username,
            'ip' => $request->ip(),
        ]);

        return redirect($this->home($user))->with('success', 'กำลังใช้สิทธิ์ของ ' . $user->username);
    }

    public function leave(Request $request)
    {
        $original = session(QaAccounts::SESSION_KEY);
        abort_unless(is_array($original) && isset($original['id']), 403);

        $qaUser = $request->user();
        $owner = User::find($original['id']);

        if (!$owner || !$owner->hasRole('superadmin')) {
            // บัญชีเดิมถูกลบหรือถูกถอดสิทธิ์ระหว่างทาง → ออกจากระบบทั้งหมด ไม่คืนสิทธิ์
            Log::warning('QA_IMPERSONATE_LEAVE_DENIED', ['original_id' => $original['id'], 'ip' => $request->ip()]);
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        Auth::guard('web')->login($owner);
        $request->session()->regenerate();
        $request->session()->forget(QaAccounts::SESSION_KEY);
        session([
            'user_rank'  => $original['user_rank'] ?? $owner->rank,
            'user_fname' => $original['user_fname'] ?? $owner->fname,
            'user_lname' => $original['user_lname'] ?? $owner->lname,
        ]);

        Log::info('QA_IMPERSONATE_LEAVE', [
            'user_id' => $owner->id,
            'from' => $qaUser?->username,
            'ip' => $request->ip(),
        ]);

        return redirect('/dashboard')->with('success', 'กลับเป็นบัญชีของคุณแล้ว');
    }

    private function home(User $user): string
    {
        if ($user->hasRole('admin')) {
            return '/dashboard';
        }
        if ($user->hasRole('user')) {
            return '/inventory_search';
        }

        return route('users.notpermission', [], false);
    }
}
