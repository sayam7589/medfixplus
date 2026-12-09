<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="utf-8">
    @include('partials.version-meta')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>เข้าสู่ระบบ — MEDFIX+</title>

    <!-- Google Font: Kanit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="adminlte/plugins/fontawesome-free/css/all.min.css">
    <!-- icheck bootstrap -->
    <link rel="stylesheet" href="adminlte/plugins/icheck-bootstrap/icheck-bootstrap.min.css">
    <!-- Theme style -->
    <link rel="stylesheet" href="adminlte/dist/css/adminlte.min.css">
    <!-- MEDFIX+ Modern Theme -->
    <link rel="stylesheet" href="{{ asset_v('css/medfix-theme.css') }}">
    <style>
        body { font-family: 'Kanit', sans-serif; }
        /* โหลดระหว่างรอระบบ ทอ. ตรวจรหัสผ่าน (กันเข้าใจว่าค้าง/กดซ้ำ) */
        .login-card-body { position: relative; }
        .login-loading { position: absolute; inset: 0; z-index: 5; display: flex; flex-direction: column; align-items: center; justify-content: center;
            text-align: center; padding: 1rem; background: rgba(255,255,255,.92); border-radius: inherit; }
        .login-loading[hidden] { display: none; }
        .login-loading .spinner-border { width: 2.6rem; height: 2.6rem; border-width: .25em; color: var(--mf-primary, #0c7187); }
        .login-loading .msg { margin-top: .75rem; font-weight: 500; color: var(--mf-text, #0f172a); }
        .login-loading .sub { color: var(--mf-text-muted, #64748b); font-size: .875rem; }
        .btn .spinner-border-sm { vertical-align: -2px; }
        @media (prefers-reduced-motion: reduce) { .login-loading .spinner-border { animation-duration: 2s; } }
    </style>
</head>

<body class="hold-transition login-page">
    <div class="login-box">
        <div class="login-logo text-center">
            <span class="logo-badge"><i class="fas fa-briefcase-medical"></i></span><br>
            <a href="{{ route('login') }}">MED<b>FIX+</b></a>
        </div>
        <!-- /.login-logo -->
        <div class="card">
            <div class="card-body login-card-body">
                @if (session('error'))
                    <p class="login-box-msg text-danger">{{ session('error') }}</p>
                @elseif (session('success'))
                    <p class="login-box-msg text-success">{{ session('success') }}</p>
                @else
                    <p class="login-box-msg">กรุณาเข้าสู่ระบบด้วย email ทอ.</p>
                @endif

                <div class="login-loading" id="loginLoading" role="status" aria-live="polite" hidden>
                    <div class="spinner-border" aria-hidden="true"></div>
                    <div class="msg" id="loginLoadingMsg">กำลังตรวจสอบบัญชีกับระบบ ทอ.…</div>
                    <div class="sub" id="loginLoadingSub">รอสักครู่ ไม่ต้องกดซ้ำ</div>
                </div>

                <form action="{{ route('login') }}" method="post" id="loginForm">
                    @csrf
                    <div class="input-group mb-3">
                        <input type="text" id="username" name="username" class="form-control"
                            placeholder="อีเมล ทอ." required>
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-envelope"></span>
                            </div>
                        </div>
                    </div>
                    <div class="input-group mb-3">
                        <input type="password" id="password" name="password" class="form-control"
                            placeholder="รหัสผ่าน" required>
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-lock"></span>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-8">
                            <button type="button" class="btn btn-link" data-toggle="modal" data-target="#exampleModal">
                                อีเมลมีปัญหา/ลืมรหัสผ่าน
                              </button>
                        </div>
                        <!-- /.col -->
                        <div class="col-4">
                            <button type="submit" class="btn btn-primary btn-block" id="loginSubmit">เข้าสู่ระบบ</button>
                        </div>
                        <!-- /.col -->
                    </div>
                </form>

                <!-- /.social-auth-links -->

                <!-- Modal -->
                <div class="modal fade" id="exampleModal" tabindex="-1" role="dialog"
                    aria-labelledby="exampleModalLabel" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="exampleModalLabel">อีเมลมีปัญหา/ลืมรหัสผ่าน</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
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

            </div>
            <!-- /.login-card-body -->
        </div>
    </div>
    <!-- /.login-box -->

    <!-- jQuery -->
    <script src="adminlte/plugins/jquery/jquery.min.js"></script>
    <!-- Bootstrap 4 -->
    <script src="adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <!-- AdminLTE App -->
    <script src="adminlte/dist/js/adminlte.min.js"></script>
    <script>
        // แสดงสถานะโหลดตอนส่งรหัสผ่าน: ถูก → ไปหน้า OTP · ผิด → หน้านี้โหลดใหม่พร้อมข้อความเดิม (overlay หายเอง)
        (function () {
            var form = document.getElementById('loginForm');
            var btn = document.getElementById('loginSubmit');
            var box = document.getElementById('loginLoading');
            var msg = document.getElementById('loginLoadingMsg');
            var sub = document.getElementById('loginLoadingSub');
            var sending = false, slowTimer = null;

            function reset() {
                sending = false;
                clearTimeout(slowTimer);
                box.hidden = true;
                btn.disabled = false;
                btn.textContent = 'เข้าสู่ระบบ';
                msg.textContent = 'กำลังตรวจสอบบัญชีกับระบบ ทอ.…';
                sub.textContent = 'รอสักครู่ ไม่ต้องกดซ้ำ';
            }

            form.addEventListener('submit', function (e) {
                if (sending) { e.preventDefault(); return; }
                if (!form.checkValidity()) { return; }
                sending = true;
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span class="sr-only">กำลังตรวจสอบ</span>';
                box.hidden = false;
                slowTimer = setTimeout(function () {
                    msg.textContent = 'ระบบ ทอ. ตอบช้ากว่าปกติ กำลังรอ…';
                    sub.textContent = 'ถ้าเกิน 1 นาที ลองรีเฟรชหน้าแล้วเข้าสู่ระบบใหม่';
                }, 8000);
            });

            // กลับมาหน้านี้ด้วยปุ่ม Back (หน้าเก่าจาก cache) ต้องไม่ค้างสถานะโหลด
            window.addEventListener('pageshow', function (e) { if (e.persisted) reset(); });
        })();
    </script>
</body>

</html>
