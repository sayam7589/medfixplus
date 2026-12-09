<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="utf-8">
    @include('partials.version-meta')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ยืนยันตัวตน — MEDFIX+</title>

    <!-- Google Font: Kanit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- หน้านี้อยู่ใต้ /login/otp จึงต้องใช้ asset() แทน path แบบ relative -->
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset_v('css/medfix-theme.css') }}">
    <style>
        body { font-family: 'Kanit', sans-serif; }

        .otp-step {
            display: inline-block;
            font-size: .75rem;
            letter-spacing: .06em;
            color: var(--mf-primary, #0c7187);
            background: rgba(12, 113, 135, .08);
            border-radius: 999px;
            padding: .15rem .7rem;
            margin-bottom: .6rem;
        }
        .otp-who { font-weight: 500; margin-bottom: .2rem; }
        .otp-hint { font-size: .88rem; color: var(--mf-text-muted, #64748b); }

        .otp-input {
            font-size: 1.9rem;
            font-weight: 500;
            letter-spacing: .45em;
            text-align: center;
            padding-left: .45em; /* ชดเชย letter-spacing ตัวสุดท้ายให้อยู่กลางจริง */
            font-variant-numeric: tabular-nums;
        }
        .otp-input::placeholder { letter-spacing: .3em; color: #cbd5e1; }

        .otp-meta { font-size: .82rem; color: var(--mf-text-muted, #64748b); }
        .otp-timer { font-variant-numeric: tabular-nums; font-weight: 500; }
        .otp-timer.is-low { color: #b45309; }

        .is-expired .otp-input,
        .is-expired #otpSubmit { opacity: .5; pointer-events: none; }
    </style>
</head>

<body class="hold-transition login-page">
    <div class="login-box">
        <div class="login-logo text-center">
            <span class="logo-badge"><i class="fas fa-shield-alt"></i></span><br>
            <a href="{{ route('login') }}">MED<b>FIX+</b></a>
        </div>

        <div class="card">
            <div class="card-body login-card-body text-center">
                <span class="otp-step">ขั้นที่ 2 จาก 2</span>
                <p class="otp-who">
                    {{ trim(($profile['rank'] ?? '') . ($profile['fname'] ?? '') . ' ' . ($profile['lname'] ?? '')) }}
                </p>
                <p class="otp-hint mb-3">
                    เปิดแอป <b>Google Authenticator</b> แล้วกรอกรหัส 6 หลัก<br>
                    จากรายการ <b>swc-authenticator</b>
                </p>

                @if (session('error'))
                    <div class="alert alert-danger py-2 small text-left" role="alert">{{ session('error') }}</div>
                @endif

                <form id="otpForm" action="{{ route('otp.verify') }}" method="post" autocomplete="off">
                    @csrf
                    <label for="otp" class="sr-only">รหัส OTP 6 หลัก</label>
                    <input type="text" id="otp" name="otp" class="form-control otp-input mb-3"
                        inputmode="numeric" pattern="[0-9 ]{6,7}" autocomplete="one-time-code"
                        placeholder="••••••" required autofocus>
                    <button type="submit" id="otpSubmit" class="btn btn-primary btn-block">ยืนยัน</button>
                    <p id="otpStatus" class="small text-muted mt-2 mb-0" role="status" aria-live="polite" hidden>กำลังยืนยันรหัสกับระบบ ทอ. · รหัสถูกจะเข้าสู่ระบบให้อัตโนมัติ</p>
                </form>

                <div class="d-flex justify-content-between otp-meta mt-3">
                    <span>หมดเวลาใน <span id="otpTimer" class="otp-timer" data-seconds="{{ $secondsLeft }}">--:--</span></span>
                    <span>กรอกได้อีก {{ $attemptsLeft }} ครั้ง</span>
                </div>

                <form action="{{ route('otp.cancel') }}" method="post" class="mt-3">
                    @csrf
                    <button type="submit" class="btn btn-link p-0">ยกเลิก กลับไปหน้าเข้าสู่ระบบ</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var form   = document.getElementById('otpForm');
            var input  = document.getElementById('otp');
            var button = document.getElementById('otpSubmit');
            var timer  = document.getElementById('otpTimer');
            var left   = parseInt(timer.getAttribute('data-seconds'), 10) || 0;
            var sent   = false;

            function format(s) {
                var m = Math.floor(s / 60), r = s % 60;
                return m + ':' + (r < 10 ? '0' : '') + r;
            }

            function lock(label, spin) {
                sent = true;
                button.disabled = true;
                button.innerHTML = (spin ? '<span class="spinner-border spinner-border-sm mr-1" aria-hidden="true"></span>' : '') + label;
                if (spin) {
                    var st = document.getElementById('otpStatus');
                    st.hidden = false;
                }
            }

            // นับถอยหลังตามเวลาที่ server กำหนด หมดแล้วพากลับไปเริ่มใหม่
            (function tick() {
                if (left <= 0) {
                    document.body.classList.add('is-expired');
                    timer.textContent = 'หมดเวลา';
                    input.disabled = true;
                    lock('หมดเวลา');
                    setTimeout(function () { window.location.href = @json(route('login', [], false)); }, 1800);
                    return;
                }
                timer.textContent = format(left);
                if (left <= 60) timer.classList.add('is-low');
                left--;
                setTimeout(tick, 1000);
            })();

            // รับเฉพาะตัวเลข ครบ 6 หลักส่งอัตโนมัติ (วางรหัสแบบมีเว้นวรรคก็ได้)
            input.addEventListener('input', function () {
                var digits = input.value.replace(/\D/g, '').slice(0, 6);
                if (input.value !== digits) input.value = digits;
                if (digits.length === 6 && !sent) {
                    lock('กำลังตรวจสอบ…', true);
                    form.submit();
                }
            });

            // กลับมาหน้านี้ด้วยปุ่ม Back ต้องไม่ค้างสถานะโหลด
            window.addEventListener('pageshow', function (e) { if (e.persisted) { window.location.reload(); } });

            // กันกดซ้ำตอนส่งเอง
            form.addEventListener('submit', function (e) {
                if (sent) { e.preventDefault(); return; }
                lock('กำลังตรวจสอบ…', true);
            });
        })();
    </script>
</body>

</html>
