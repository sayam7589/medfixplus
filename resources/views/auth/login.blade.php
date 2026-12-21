<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="utf-8">
    @include('partials.version-meta')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>เข้าสู่ระบบ — MEDCAS</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset_v('img/medcas-icon.svg') }}">

    <!-- Google Font: Kanit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/fontawesome-free/css/all.min.css') }}">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte.min.css') }}">
    <!-- MEDCAS Modern Theme (2.15.1: หน้าเข้าสู่ระบบแบบแบ่งสองฝั่ง — คลาส .mf-auth-*) -->
    <link rel="stylesheet" href="{{ asset_v('css/medfix-theme.css') }}">
    <style>
        /* โหลดระหว่างรอระบบ ทอ. ตรวจรหัสผ่าน (กันเข้าใจว่าค้าง/กดซ้ำ) */
        .login-loading { position: absolute; inset: 0; z-index: 5; display: flex; flex-direction: column; align-items: center; justify-content: center;
            text-align: center; padding: 1rem; background: rgba(255,255,255,.93); border-radius: inherit; }
        .login-loading[hidden] { display: none; }
        .login-loading .spinner-border { width: 2.6rem; height: 2.6rem; border-width: .25em; color: var(--mf-primary, #0c7187); }
        .login-loading .msg { margin-top: .75rem; font-weight: 500; color: var(--mf-text, #0f172a); }
        .login-loading .sub { color: var(--mf-text-muted, #64748b); font-size: .875rem; }
        .btn .spinner-border-sm, .mf-auth-submit .spinner-border-sm { vertical-align: -2px; }
        @media (prefers-reduced-motion: reduce) { .login-loading .spinner-border { animation-duration: 2s; } }
    </style>
</head>

<body class="mf-auth">
<div class="mf-auth-wrap">
    <main class="mf-auth-form-side">
        <div class="mf-auth-card">
            <div class="mf-auth-mobile-brand">
                <span class="mf-brand-mark" style="width:44px;height:44px;flex-basis:44px;font-size:1.15rem;border-radius:12px"><x-medcas-mark /></span>
                <div>
                    <div class="mf-brand-name" style="font-size:1.05rem">MED<b>CAS</b></div>
                    <div class="mf-brand-sub" style="font-size:.8rem">ระบบครุภัณฑ์สายสื่อสาร และใบแจ้งซ่อม</div>
                </div>
            </div>

            <h1>เข้าสู่ระบบ</h1>
            <p class="mf-auth-lead">กรอกอีเมล ทอ. และรหัสผ่านเพื่อเริ่มต้นทำงาน</p>

            @if (session('error'))
                <div class="mf-auth-msg is-error" role="alert"><i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i>{{ session('error') }}</div>
            @elseif (session('success'))
                <div class="mf-auth-msg is-ok" role="status"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i>{{ session('success') }}</div>
            @endif

            <div class="login-loading" id="loginLoading" role="status" aria-live="polite" hidden>
                <div class="spinner-border" aria-hidden="true"></div>
                <div class="msg" id="loginLoadingMsg">กำลังตรวจสอบบัญชีกับระบบ ทอ.…</div>
                <div class="sub" id="loginLoadingSub">รอสักครู่ ไม่ต้องกดซ้ำ</div>
            </div>

            <form action="{{ route('login') }}" method="post" id="loginForm">
                @csrf
                <div class="mf-field">
                    <label for="username">อีเมล ทอ.</label>
                    <div class="mf-field-control">
                        <input type="text" id="username" name="username" class="form-control"
                            placeholder="ชื่อผู้ใช้ หรือ name@rtaf.mi.th" autocomplete="username" required autofocus>
                        <i class="fas fa-envelope mf-ic" aria-hidden="true"></i>
                    </div>
                </div>
                <div class="mf-field">
                    <label for="password">รหัสผ่าน</label>
                    <div class="mf-field-control">
                        <input type="password" id="password" name="password" class="form-control"
                            placeholder="รหัสผ่านอีเมล ทอ." autocomplete="current-password" required>
                        <i class="fas fa-lock mf-ic" aria-hidden="true"></i>
                        <button type="button" class="mf-pw-toggle" id="pwToggle" aria-label="แสดงรหัสผ่าน" aria-pressed="false">
                            <i class="far fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="mf-caps" id="capsHint"><i class="fas fa-arrow-up mr-1" aria-hidden="true"></i>Caps Lock เปิดอยู่</div>
                </div>

                <button type="submit" class="mf-auth-submit" id="loginSubmit">
                    <span class="label">เข้าสู่ระบบ</span>
                    <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </button>
            </form>

            <div class="mf-auth-links">
                <button type="button" class="btn btn-link" data-toggle="modal" data-target="#exampleModal">อีเมลมีปัญหา / ลืมรหัสผ่าน</button>
                <span class="mf-enter-hint">กด <span class="mf-kbd">Enter</span> เพื่อเข้าสู่ระบบ</span>
            </div>
        </div>
    </main>

    @include('auth.partials.brand')
</div>

<!-- Modal: อีเมลมีปัญหา/ลืมรหัสผ่าน (เนื้อหาเดิม) -->
<div class="modal fade" id="exampleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">อีเมลมีปัญหา/ลืมรหัสผ่าน</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="ปิด">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <ol type="1">
                    <li>การแจ้งปัญหา Email
                        <ul>
                            <li><a href="https://rtaf.site/annouce/emailhelpdesk.png" target="_blank" rel="noopener noreferrer">https://rtaf.site/annouce/emailhelpdesk.png</a></li>
                        </ul>
                    </li>
                    <li>การตั้งรหัสผ่านใหม่ด้วยตนเอง
                        <ul>
                            <li><a href="https://rtaf.site/annouce/reset_pass_email.png" target="_blank" rel="noopener noreferrer">https://rtaf.site/annouce/reset_pass_email.png</a></li>
                        </ul>
                    </li>
                    <li>กรณีสมัคร Email ใหม่ทำได้ดังนี้
                        <ul>
                            <li>ประสาน แผนกธุรการหน่วยในการส่งข้อมูลมาที่ HelpDesk</li>
                            <li>กรณีส่งเอง
                                <ul>
                                    <li>กรอกแบบฟอร์ม <a href="https://rtaf.site/annouce/apply_rtafmail.xlsx" target="_blank" rel="noopener noreferrer">https://rtaf.site/annouce/apply_rtafmail.xlsx</a> ให้ครบถ้วน</li>
                                    <li>ใช้ Email ภายนอกของท่านเช่น Gmail , Hotmail แนบแฟ้มตามข้อ B ส่งมาที่ support@rtaf.mi.th</li>
                                    <li>รอการตอบกลับจาก support@rtaf.mi.th</li>
                                </ul>
                            </li>
                        </ul>
                    </li>
                </ol>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">ปิด</button>
            </div>
        </div>
    </div>
</div>

<!-- jQuery + Bootstrap 4 (ใช้กับกล่องอีเมลมีปัญหา) -->
<script src="{{ asset('adminlte/plugins/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script>
    // แสดงสถานะโหลดตอนส่งรหัสผ่าน: ถูก → ไปหน้า OTP · ผิด → หน้านี้โหลดใหม่พร้อมข้อความเดิม (overlay หายเอง)
    (function () {
        var form = document.getElementById('loginForm');
        var btn = document.getElementById('loginSubmit');
        var box = document.getElementById('loginLoading');
        var msg = document.getElementById('loginLoadingMsg');
        var sub = document.getElementById('loginLoadingSub');
        var pw = document.getElementById('password');
        var tg = document.getElementById('pwToggle');
        var caps = document.getElementById('capsHint');
        var btnHtml = btn.innerHTML;
        var sending = false, slowTimer = null;

        function reset() {
            sending = false;
            clearTimeout(slowTimer);
            box.hidden = true;
            btn.disabled = false;
            btn.innerHTML = btnHtml;
            msg.textContent = 'กำลังตรวจสอบบัญชีกับระบบ ทอ.…';
            sub.textContent = 'รอสักครู่ ไม่ต้องกดซ้ำ';
        }

        form.addEventListener('submit', function (e) {
            if (sending) { e.preventDefault(); return; }
            if (!form.checkValidity()) { return; }
            sending = true;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span>กำลังตรวจสอบ…</span>';
            box.hidden = false;
            slowTimer = setTimeout(function () {
                msg.textContent = 'ระบบ ทอ. ตอบช้ากว่าปกติ กำลังรอ…';
                sub.textContent = 'ถ้าเกิน 1 นาที ลองรีเฟรชหน้าแล้วเข้าสู่ระบบใหม่';
            }, 8000);
        });

        // แสดง/ซ่อนรหัสผ่าน + เตือน Caps Lock
        tg.addEventListener('click', function () {
            var show = pw.type === 'password';
            pw.type = show ? 'text' : 'password';
            tg.setAttribute('aria-pressed', show ? 'true' : 'false');
            tg.setAttribute('aria-label', show ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน');
            tg.innerHTML = show ? '<i class="far fa-eye-slash" aria-hidden="true"></i>' : '<i class="far fa-eye" aria-hidden="true"></i>';
            pw.focus();
        });
        ['keydown', 'keyup'].forEach(function (ev) {
            pw.addEventListener(ev, function (e) { if (e.getModifierState) caps.classList.toggle('is-on', e.getModifierState('CapsLock')); });
        });
        pw.addEventListener('blur', function () { caps.classList.remove('is-on'); });

        // กลับมาหน้านี้ด้วยปุ่ม Back (หน้าเก่าจาก cache) ต้องไม่ค้างสถานะโหลด
        window.addEventListener('pageshow', function (e) { if (e.persisted) reset(); });
    })();
</script>
</body>

</html>
