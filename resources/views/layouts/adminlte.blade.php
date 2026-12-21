<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="utf-8">
    @include('partials.version-meta')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') — MEDCAS @else MEDCAS @endif</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset_v('img/medcas-icon.svg') }}">

    <!-- Google Font: Kanit (เฉพาะ weight ที่ใช้จริง — ลดขนาดโหลดฟอนต์) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/fontawesome-free/css/all.min.css') }}">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte.min.css') }}">
    <style>

        body {
            font-family: 'Kanit', sans-serif;
        }

        h1, h2, h3, h4, h5, h6, .h1, .h2, .h3, .h4, .h5, .h6 {
            font-family: 'Kanit', sans-serif;
        }

        .navbar, .sidebar, .content-wrapper, .main-footer {
            font-family: 'Kanit', sans-serif;
        }

    </style>
    <!-- MEDCAS Modern Theme (ต้องโหลดหลัง adminlte.min.css) -->
    <link rel="stylesheet" href="{{ asset_v('css/medfix-theme.css') }}">

    <!-- Page style -->
    @yield('style')

</head>

<body class="hold-transition sidebar-mini">

    <!-- Alert -->
    @include('sweetalert::alert')
    @include('partials.qa-banner')
    @include('partials.form-errors')
    <!-- Site wrapper -->
    <div class="wrapper">
        <!-- Navbar -->
        {{-- 2.15.0: แถบบนแบบลอย (แนวทางจาก Stock Service) — คำทักทายตามช่วงเวลา + เวลา/วันที่ · ปุ่มแดชบอร์ด · รูปผู้ใช้ --}}
        @php
            $mfNow = now('Asia/Bangkok');
            $mfHour = (int) $mfNow->format('G');
            [$mfGreet, $mfGreetIcon] = $mfHour < 12 ? ['สวัสดีตอนเช้า', 'sun'] : ($mfHour < 17 ? ['สวัสดีตอนบ่าย', 'cloud-sun'] : ['สวัสดีตอนเย็น', 'moon']);
            $mfDays = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'];
            $mfMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
            $mfDate = $mfDays[(int) $mfNow->format('w')] . ' ' . $mfNow->format('j') . ' ' . $mfMonths[(int) $mfNow->format('n')];
            $mfInitial = mb_substr(trim((string) (session('user_fname') ?: (auth()->user()->fname ?? ''))) ?: '?', 0, 1);
        @endphp
        <nav class="main-header navbar navbar-expand navbar-white navbar-light mf-topbar">
            <!-- Left navbar links -->
            <ul class="navbar-nav">
                {{-- 2.14.5: ปุ่มสามขีดใช้เปิดเมนูบนมือถือ/แท็บเล็ตเท่านั้น — จอคอมเมนูแสดงตลอด ไม่ต้องย่อ --}}
                <li class="nav-item d-lg-none">
                    <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="เปิด/ปิดเมนู"><i
                            class="fas fa-bars"></i></a>
                </li>
                <li class="nav-item mf-greet">
                    <span class="mf-greet-ic" aria-hidden="true"><i class="fas fa-{{ $mfGreetIcon }}"></i></span>
                    <span class="mf-greet-text">
                        <b>{{ $mfGreet }}</b>
                        <small><span data-mf-clock>{{ $mfNow->format('H:i') }}</span><span class="mf-greet-dot">·</span>{{ $mfDate }}</small>
                    </span>
                </li>
            </ul>

            <!-- Right navbar links: แดชบอร์ด + ผู้ใช้/ออกจากระบบ -->
            <ul class="navbar-nav ml-auto">
                {{-- 2.15.5: ปุ่มรวมเมนู (แทนปุ่มแดชบอร์ด) — กดแล้วเห็นทุกเมนูเป็นช่อง ๆ ตามสิทธิ์เดียวกับเมนูซ้าย · 2.15.6: ไอคอนสีเดียวกันทั้งหมด --}}
                @php
                    $mfUser = auth()->user();
                    $mfIsSuper = (bool) $mfUser?->hasRole('superadmin');
                    $mfIsAdmin = $mfIsSuper || (bool) $mfUser?->hasRole('admin');
                    $mfApps = [
                        'เมนูหลัก' => array_values(array_filter([
                            ['/dashboard', 'tachometer-alt', 'แดชบอร์ด'],
                            [route('medfix', [], false), 'wrench', 'รายการแจ้งซ่อม'],
                            ['/inventorys_index', 'desktop', 'บัญชีสินทรัพย์'],
                            ['/inventorys_create', 'plus-circle', 'เพิ่มสินทรัพย์'],
                            ['/projects_index', 'file-signature', 'โครงการจัดซื้อ'],
                            $mfIsAdmin ? [route('network_diagrams.index', [], false), 'project-diagram', 'ผังเครือข่าย'] : null,
                        ])),
                        'ตั้งค่าระบบ' => $mfIsSuper ? [
                            [route('inventory_duplicates.index', [], false), 'clone', 'ตรวจข้อมูลซ้ำ'],
                            [route('inventory_import.index', [], false), 'file-import', 'นำเข้าไฟล์'],
                            [route('inventory_brands.create', [], false), 'tags', 'ยี่ห้อ'],
                            [route('department.create', [], false), 'building', 'หน่วยปฏิบัติงาน'],
                            [route('problem_issue.create', [], false), 'exclamation-triangle', 'ปัญหาที่พบ'],
                            [route('problem_solving.create', [], false), 'tools', 'วิธีแก้ไข'],
                            [route('users.permissions.index', [], false), 'user-shield', 'สิทธิ์การใช้งาน'],
                        ] : [],
                    ];
                    $mfPath = '/' . ltrim(request()->path(), '/');
                @endphp
                <li class="nav-item dropdown mf-apps">
                    <a class="nav-link mf-apps-btn" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false"
                        aria-label="เมนูทั้งหมด" title="เมนูทั้งหมด"><i class="fas fa-th-large" aria-hidden="true"></i></a>
                    <div class="dropdown-menu dropdown-menu-right mf-apps-menu">
                        @foreach ($mfApps as $group => $apps)
                            @continue(! $apps)
                            <div class="mf-apps-head">{{ $group }}</div>
                            <div class="mf-apps-grid">
                                @foreach ($apps as [$href, $icon, $label])
                                    @php $isHere = $mfPath === $href; @endphp
                                    <a href="{{ $href }}" class="mf-app{{ $isHere ? ' is-current' : '' }}"{!! $isHere ? ' aria-current="page"' : '' !!}>
                                        <span class="mf-app-ic"><i class="fas fa-{{ $icon }}" aria-hidden="true"></i></span>
                                        <span class="mf-app-label">{{ $label }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link mf-user-btn" data-toggle="dropdown" href="#" role="button" aria-label="เมนูผู้ใช้">
                        <span class="mf-avatar" aria-hidden="true">{{ $mfInitial }}<span class="mf-avatar-dot"></span></span>
                        <span class="d-none d-md-inline mf-user-name">
                            @auth
                                {{ session()->get('user_rank') }}
                                {{ session()->get('user_fname') }}
                            @endauth
                        </span>
                        <i class="fas fa-angle-down text-muted"></i>
                    </a>
                    <div class="dropdown-menu dropdown-menu-right">
                        <span class="dropdown-item-text text-muted small">
                            @auth
                                {{-- 2.15.1: ถ้า session ไม่มีชื่อ ใช้ชื่อจากบัญชี --}}
                                {{ session('user_rank') ?: auth()->user()->rank }}
                                {{ session('user_fname') ?: auth()->user()->fname }}
                                {{ session('user_lname') ?: auth()->user()->lname }}
                            @endauth
                        </span>
                        @include('partials.qa-switcher')
                        <div class="dropdown-divider"></div>
                        <a href="#" class="dropdown-item text-danger" role="button" data-logout>
                            <i class="fas fa-sign-out-alt mr-2"></i>ออกจากระบบ
                        </a>
                    </div>
                </li>
            </ul>
        </nav>
        <!-- /.navbar -->


        <!-- Main Sidebar Container -->
        <aside class="main-sidebar sidebar-dark-primary elevation-4">
            <!-- Brand Logo -->
            {{-- 2.15.5: ชื่อระบบใหญ่และเด่นขึ้น + คำอธิบายสั้น (เอาช่องค้นหาเมนูออก) --}}
            <a href="/dashboard" class="brand-link d-flex align-items-center mf-brand">
                <span class="brand-icon"><x-medcas-mark /></span>
                <span class="mf-brand-text">
                    <span class="brand-text">MED<b>CAS</b></span>
                    {{-- 2.15.16: ชื่อหน่วยเต็ม "กรมแพทย์ทหารอากาศ" — บรรทัดเดียวยาวเกินแถบเมนู (ถูกตัด …) จึงแยก 2 บรรทัด --}}
                    <small class="mf-brand-tag">ครุภัณฑ์สายสื่อสาร<br>กรมแพทย์ทหารอากาศ</small>
                </span>
            </a>

            <!-- Sidebar -->
            <div class="sidebar">
                {{-- 2.15.0: ย้ายชื่อผู้ใช้ไปที่รูปผู้ใช้บนแถบบน --}}
                <!-- Sidebar Menu -->
                <nav class="mt-2">
                    <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu"
                        data-accordion="false">
                        <!-- Add icons to the links using the .nav-icon class
               with font-awesome or any other icon font library -->
                        {{-- 2.15.0: แบ่งเมนูเป็นหมวด (แนวทางจาก Stock Service) --}}
                        <li class="nav-header">เมนู</li>
                        <li class="nav-item">
                            <a href="/dashboard" class="nav-link">
                                <i class="nav-icon fas fa-tachometer-alt"></i>
                                <p>แดชบอร์ด</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('medfix') }}" class="nav-link">
                                <i class="nav-icon fas fa-wrench"></i>
                                <p>
                                รายการแจ้งซ่อม
                                @php
                                    // นับงานค้างเฉพาะหน่วยของผู้ใช้ (superadmin นับทั้งหมด) — เดิมนับทั้งระบบ ไม่ตรงกับรายการที่เปิดเห็น
                                    $count_medfix = \App\Support\UnitScope::applyToRepairs(DB::table('medfix'), \App\Support\UnitScope::departmentIds())->where('medfix_status', '0')->count();
                                @endphp
                                <span class="right badge badge-warning">{{$count_medfix}}</span>
                                </p>
                            </a>
                        </li>


                        <li class="nav-header">ข้อมูลสินทรัพย์</li>
                        <li class="nav-item">
                            {{-- หัวข้อที่มีเมนูย่อยเป็นปุ่ม toggle ไม่ใช่ลิงก์ปลายทาง (เดิมชี้ /projects_index ผิดหมวด) --}}
                            <a href="#" class="nav-link">
                                <i class="nav-icon fas fa-save"></i>
                                <p>
                                    บัญชีสินทรัพย์
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>

                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="/inventorys_index" class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>รายการบัญชีสินทรัพย์</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="/inventorys_create" class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>เพิ่มบัญชีสินทรัพย์</p>
                                    </a>
                                </li>
                                @if (auth()->user()?->hasRole('superadmin'))
                                    <li class="nav-item">
                                        <a href="{{ route('inventory_duplicates.index', [], false) }}" class="nav-link">
                                            <i class="far fa-circle nav-icon"></i>
                                            <p>ตรวจข้อมูลซ้ำ</p>
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <i class="nav-icon far fa-clipboard"></i>
                                <p>
                                    โครงการจัดซื้อ
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>

                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="/projects_index" class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>รายการโครงการจัดซื้อ</p>
                                    </a>
                                </li>
                                @role('superadmin')
                                <li class="nav-item">
                                    <a href="/projects_create" class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>เพิ่มโครงการจัดซื้อ</p>
                                    </a>
                                </li>
                                @endrole
                            </ul>
                        </li>
                        @hasanyrole('admin|superadmin')
                        <li class="nav-item">
                            <a href="{{ route('network_diagrams.index') }}" class="nav-link">
                                <i class="nav-icon fas fa-project-diagram"></i>
                                <p>
                                    ผังเครือข่าย
                                </p>
                            </a>
                        </li>
                        @endhasanyrole
                        {{-- ข้อมูลตั้งต้นที่ทุกหน่วยใช้ร่วมกัน (ปัญหา/วิธีแก้, ยี่ห้อ, หน่วย) และสิทธิ์ผู้ใช้ — จัดการได้เฉพาะ superadmin --}}
                        @role('superadmin')
                        <li class="nav-header">ตั้งค่าระบบ</li>
                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <i class="nav-icon fas fa-exclamation-triangle"></i>
                                <p>
                                    การแก้ไขปัญหา
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>

                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="{{ route('problem_issue.create') }}" class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>ปัญหาที่พบ</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('problem_solving.create') }}" class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>วิธีแก้ไข</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        {{-- 2.9.1: ซ่อนเมนูเมื่อไม่มีสินทรัพย์ประเภทเดิมเหลือแล้ว (หน้า /inventory_types/regroup ยังเปิดได้) --}}
                        @php($legacyLeft = \App\Support\InventoryTypeCatalog::legacyInventoryCount())
                        @if ($legacyLeft > 0)
                        <li class="nav-item" id="menuRegroup">
                            <a href="{{ route('inventory_types.regroup') }}" class="nav-link">
                                <i class="nav-icon fas fa-layer-group"></i>
                                <p>
                                    จัดกลุ่มประเภทสินทรัพย์
                                    <span class="right badge badge-warning">{{ number_format($legacyLeft) }}</span>
                                </p>
                            </a>
                        </li>
                        @endif
                        <li class="nav-item">
                            <a href="{{ route('inventory_brands.create') }}" class="nav-link">
                                <i class="nav-icon fas fa-box"></i>
                                <p>
                                    ยี่ห้อ
                                </p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('department.create') }}" class="nav-link">
                                <i class="nav-icon fas fa-building"></i>
                                <p>
                                    หน่วยปฏิบัติงาน
                                </p>
                            </a>
                        </li>


                        <li class="nav-item">
                            <a href="{{ route('users.permissions.index') }}" class="nav-link">
                                <i class="nav-icon fas fa-user-shield"></i>
                                <p>
                                    สิทธิ์การใช้งาน
                                </p>
                            </a>
                        </li>
                        @endrole
                        {{-- 2.12.1: เอาเมนู "นำเข้าไฟล์" ออกจากแถบข้าง (พี่สั่ง) — เข้าได้จากปุ่มในหน้ารายการบัญชีสินทรัพย์ (superadmin) --}}
                        <li class="nav-header">อื่น ๆ</li>
                        <li class="nav-item mf-logout">
                            {{-- ฟอร์ม logout ใช้ร่วมกับ dropdown ใน navbar ด้านบน · 2.11.1: กดแล้วถามยืนยันด้วย SweetAlert ก่อนออก --}}
                            <form name="signout" id="signout" method="POST" action="{{ route('logout') }}">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ auth()->user()->id }}">
                                <a href="#" class="nav-link" role="button" data-logout>
                                    <i class="nav-icon fas fa-sign-out-alt"></i>
                                    <p>
                                        ออกจากระบบ
                                    </p>
                                </a>
                            </form>
                        </li>

                    </ul>
                </nav>
                <!-- /.sidebar-menu -->
            </div>
            <!-- /.sidebar -->
        </aside>





        <!-- Content Wrapper. Contains page content -->
        @yield('content')
        <!-- /.content-wrapper -->






        <footer class="main-footer">
            <strong>Developed by Medical RTAF</strong>
            <span class="float-right text-muted small mf-version">MEDCAS v{{ \App\Support\AppVersion::version() }}</span>
        </footer>

        <!-- Control Sidebar -->
        <aside class="control-sidebar control-sidebar-dark">
            <!-- Control sidebar content goes here -->
        </aside>
        <!-- /.control-sidebar -->
    </div>
    <!-- ./wrapper -->

    <!-- jQuery -->
    <script src="{{ asset('adminlte/plugins/jquery/jquery.min.js') }}"></script>
    <!-- Bootstrap 4 -->
    <script src="{{ asset('adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <!-- AdminLTE App -->
    <script src="{{ asset('adminlte/dist/js/adminlte.min.js') }}"></script>
    <!-- Page Script -->
    <script src="{{ asset('adminlte/plugins/bs-custom-file-input/bs-custom-file-input.min.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/datatables-buttons/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/datatables-buttons/js/buttons.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/jszip/jszip.min.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/pdfmake/pdfmake.min.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/pdfmake/vfs_fonts_thai.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/datatables-buttons/js/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/datatables-buttons/js/buttons.print.min.js') }}"></script>
    <script src="{{ asset('adminlte/plugins/datatables-buttons/js/buttons.colVis.min.js') }}"></script>

    <script>
        $(function () {
          bsCustomFileInput.init();
        });

        // ค่า default กลางของ DataTables (ทุกหน้า): ข้อความภาษาไทย
        // ตั้งก่อนสคริปต์ของแต่ละหน้า จึงมีผลกับทุกตารางโดยไม่ต้องแก้รายหน้า
        if ($.fn.dataTable) {
            $.extend(true, $.fn.dataTable.defaults, {
                language: {
                    search: 'ค้นหา:',
                    lengthMenu: 'แสดง _MENU_ รายการ',
                    info: 'แสดง _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ',
                    infoEmpty: 'ไม่มีข้อมูล',
                    infoFiltered: '(กรองจากทั้งหมด _MAX_ รายการ)',
                    zeroRecords: 'ไม่พบข้อมูลที่ค้นหา',
                    emptyTable: 'ไม่มีข้อมูลในตาราง',
                    processing: 'กำลังโหลด...',
                    paginate: { first: 'หน้าแรก', previous: 'ก่อนหน้า', next: 'ถัดไป', last: 'หน้าสุดท้าย' }
                }
            });
        }
    </script>

    <script>
        // 2.11.1: ออกจากระบบต้องถามยืนยันก่อน (SweetAlert) · หน้าไหนยังไม่ได้โหลด SweetAlert จะโหลดให้ตอนกด
        // (sweetalert::alert โหลดสคริปต์เฉพาะหน้าที่มีแจ้งเตือน/ปุ่มลบ เดิมเลยไม่มี Swal ในบางหน้า)
        function mfWithSwal(cb) {
            if (window.Swal) return cb();
            var s = document.createElement('script');
            s.src = @json(asset_v('vendor/sweetalert/sweetalert.all.js'));
            s.onload = function () { cb(); };
            s.onerror = function () { cb(); };
            document.head.appendChild(s);
        }
        $(document).on('click', '[data-logout]', function (e) {
            e.preventDefault();
            var form = document.getElementById('signout');
            mfWithSwal(function () {
                if (!window.Swal) { if (window.confirm('ต้องการออกจากระบบใช่หรือไม่?')) form.submit(); return; }
                Swal.fire({
                    icon: 'question',
                    title: 'ออกจากระบบ?',
                    text: 'เมื่อต้องการใช้งานต่อ ต้องเข้าสู่ระบบใหม่อีกครั้ง',
                    showCancelButton: true,
                    confirmButtonText: 'ออกจากระบบ',
                    cancelButtonText: 'ยกเลิก',
                    reverseButtons: true,
                    focusCancel: true,
                    customClass: { confirmButton: 'mf-swal-danger' }
                }).then(function (r) { if (r.isConfirmed) form.submit(); });
            });
        });

        // 2.11.0: การ์ดสรุป (x-stat search=...) → ค้นในตาราง DataTables ตัวแรกของหน้า แล้วเลื่อนลงไปที่ตาราง
        $(document).on('click', '[data-kpi-search]', function () {
            if (!$.fn.dataTable) return;
            var $t = $($.fn.dataTable.tables()).first();
            if (!$t.length) return;
            var dt = $t.DataTable(), v = $(this).attr('data-kpi-search') || '', col = $(this).attr('data-kpi-col'), re = $(this).is('[data-kpi-regex]');
            dt.search('').columns().search('');
            if (v !== '') { if (col !== undefined) dt.column(parseInt(col, 10)).search(v, re, !re); else dt.search(v); }
            dt.draw();
            $('.mf-kpi').removeClass('is-active');
            if (v !== '') $(this).closest('.mf-kpi').addClass('is-active');
            var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            $('html, body').animate({ scrollTop: Math.max(0, $t.closest('.card').offset().top - 70) }, reduce ? 0 : 250);
        });
    </script>

    <!-- ===== Smooth Navigation (ไม่เปลี่ยน behavior — ลิงก์ยังทำงานแบบเดิม) ===== -->
    <div id="mf-pagebar"></div>
    <script>
    (function () {
        var bar = document.getElementById('mf-pagebar');

        // ลิงก์ที่ถือว่าเป็นการ "เปลี่ยนหน้า" จริง
        function isNavLink(a) {
            if (!a || !a.href) return false;
            var href = a.getAttribute('href') || '';
            if (href === '' || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) return false;
            if (a.target && a.target !== '_self') return false;
            if (a.hasAttribute('download')) return false;
            // ปุ่ม widget ของ Bootstrap/AdminLTE ไม่ใช่การเปลี่ยนหน้า
            if (a.hasAttribute('data-toggle') || a.hasAttribute('data-widget') ||
                a.hasAttribute('data-dismiss') || a.hasAttribute('data-card-widget') ||
                a.hasAttribute('data-slide')) return false;
            // ปุ่มลบที่ SweetAlert ดักไว้ (ไม่ใช่การเปลี่ยนหน้าทันที และห้าม prefetch URL ลบข้อมูล)
            if (a.hasAttribute('data-confirm-delete')) return false;
            if (/destroy|_destroy/.test(a.pathname)) return false;
            return a.origin === location.origin;
        }

        var barTimer;
        function startBar() {
            bar.classList.remove('loading');
            void bar.offsetWidth; // restart transition
            bar.classList.add('loading');
            // กันแถบค้าง กรณีการนำทางถูกยกเลิก (เช่น กดยกเลิกใน SweetAlert)
            clearTimeout(barTimer);
            barTimer = setTimeout(function () { bar.classList.remove('loading'); }, 8000);
        }

        // 1) แถบโหลดตอนคลิกลิงก์ / submit ฟอร์ม
        document.addEventListener('click', function (e) {
            if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey) return;
            var a = e.target.closest('a');
            if (isNavLink(a)) startBar();
        }, true);
        document.addEventListener('submit', function () { startBar(); }, true);
        window.addEventListener('pageshow', function () { bar.classList.remove('loading'); });

        // 2) Prefetch หน้าไว้ล่วงหน้าตอน hover (เปิดเร็วขึ้นเพราะ browser cache ไว้แล้ว)
        var prefetched = {};
        document.addEventListener('mouseover', function (e) {
            var a = e.target.closest('a');
            if (!isNavLink(a)) return;
            var url = a.href.split('#')[0];
            if (prefetched[url] || url === location.href.split('#')[0]) return;
            prefetched[url] = true;
            var l = document.createElement('link');
            l.rel = 'prefetch';
            l.href = url;
            document.head.appendChild(l);
        }, { passive: true });

        // Fallback: ถ้าหน้าไหนมี #example1/#example2 แต่ไม่ได้ init DataTables
        // ให้แสดงตารางตามปกติหลังโหลดเสร็จ (กันตารางหายถาวร)
        window.addEventListener('load', function () {
            setTimeout(function () {
                document.querySelectorAll('#example1, #example2').forEach(function (t) {
                    t.classList.add('mf-dt-show');
                });
            }, 300);
        });

        // 3) จำตำแหน่ง scroll ของ sidebar ระหว่างเปลี่ยนหน้า
        var sb = document.querySelector('.main-sidebar .sidebar');
        if (sb) {
            var saved = sessionStorage.getItem('mf-sidebar-scroll');
            if (saved) sb.scrollTop = parseInt(saved, 10);
            window.addEventListener('beforeunload', function () {
                sessionStorage.setItem('mf-sidebar-scroll', sb.scrollTop);
            });
        }

        // 4) ไฮไลต์เมนูของหน้าปัจจุบัน + กางเมนูย่อยค้างไว้ (ลดความรู้สึก "เริ่มใหม่" ทุกหน้า)
        var path = location.pathname.replace(/\/+$/, '') || '/';
        document.querySelectorAll('.nav-sidebar a.nav-link[href]').forEach(function (a) {
            var href = a.getAttribute('href');
            if (!href || href.charAt(0) === '#') return;
            // ข้ามเมนูหัวข้อที่มีเมนูย่อย (เป็นปุ่ม toggle ไม่ใช่หน้าปลายทาง)
            // เพราะ href ของหัวข้อหลายอันชี้ /projects_index ซ้ำกัน ทำให้ไฮไลต์ติดทั้งแถบ
            var li = a.closest('.nav-item');
            if (li && li.querySelector(':scope > .nav-treeview')) return;
            var linkPath = new URL(a.href).pathname.replace(/\/+$/, '') || '/';
            if (linkPath === path) {
                a.classList.add('mf-active');
                var tree = a.closest('.nav-treeview');
                if (tree) {
                    var parent = tree.closest('.nav-item');
                    if (parent) parent.classList.add('menu-open');
                }
            }
        });
    })();
    </script>



<!--****Page Script**** -->
    <script>
        // 2.15.0: นาฬิกาบนแถบบน (ค่าเริ่มต้นมาจากเซิร์ฟเวอร์ เวลาไทย)
        (function () {
            var el = document.querySelector('[data-mf-clock]');
            if (!el) return;
            function tick() {
                var d = new Date();
                el.textContent = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
            }
            setInterval(tick, 30000);
        })();
    </script>
@yield('scripts')
</body>

</html>
