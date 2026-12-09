@extends('layouts.adminlte')

@section('style')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">
    <style>
    .content {
        display: none;
        }
    </style>

@endsection

@section('title', 'รายการบัญชีสินทรัพย์')

@section('content')
   <!-- Display flash message -->
<div class="content-wrapper">
 @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
 @endif
    {{-- 2.10.0: หัวหน้าแบบมีภาพประกอบ (ชีสะวาดใหม่ โทนธีม) + การ์ดสรุปที่กดแล้วกรองรายการได้ --}}
    @php
        $units = $filterUnits->keys();
        $scopeText = $units->count() === 0 ? 'ในหน่วยของคุณ' : ($units->count() <= 2 ? 'ของ' . $units->implode(' และ ') : 'ของ ' . $units->count() . ' หน่วยที่คุณดูแล');
        $pct = fn ($n) => $stats['total'] ? round($n * 100 / $stats['total']) : 0;
    @endphp
    <section class="content-header mf-page-hero-wrap">
        <div class="container-fluid">
            <div class="mf-page-hero">
                <div class="mf-page-hero-text">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/dashboard">หน้าหลัก</a></li>
                        <li class="breadcrumb-item active">รายการบัญชีสินทรัพย์</li>
                    </ol>
                    <h1>รายการบัญชีสินทรัพย์</h1>
                    <p class="mf-page-hero-sub">ครุภัณฑ์คอมพิวเตอร์และอุปกรณ์{{ $scopeText }} ทั้งหมด {{ number_format($stats['total']) }}&nbsp;รายการ</p>
                    <div class="mf-page-hero-actions">
                        <a href="{{ route('inventorys.create') }}" class="btn btn-primary"><i class="fas fa-plus" aria-hidden="true"></i> เพิ่มบัญชีสินทรัพย์</a>
                        @role('superadmin')
                            <a href="{{ route('inventory_import.index') }}" class="btn btn-default"><i class="fas fa-file-import" aria-hidden="true"></i> นำเข้าไฟล์</a>
                        @endrole
                    </div>
                </div>
                {{-- width/height กันภาพขยายเต็มจอถ้า CSS ยังไม่โหลด --}}
                <svg class="mf-page-hero-art" width="260" height="149" viewBox="0 0 280 160" aria-hidden="true" focusable="false">
                    <ellipse cx="166" cy="96" rx="112" ry="60" fill="#e6f3f7"/>
                    <circle cx="238" cy="34" r="22" fill="#d9f3ef"/>
                    <circle cx="40" cy="58" r="5" fill="#14b8a6" opacity=".35"/>
                    <circle cx="258" cy="128" r="4" fill="#0c7187" opacity=".3"/>
                    <rect x="92" y="26" width="120" height="82" rx="10" fill="#fff" stroke="#0c7187" stroke-width="3"/>
                    <rect x="102" y="36" width="100" height="58" rx="5" fill="#e6f3f7"/>
                    <rect x="114" y="70" width="12" height="16" rx="3" fill="#14b8a6"/>
                    <rect x="132" y="58" width="12" height="28" rx="3" fill="#0c7187"/>
                    <rect x="150" y="64" width="12" height="22" rx="3" fill="#14b8a6"/>
                    <rect x="168" y="48" width="12" height="38" rx="3" fill="#0a637b"/>
                    <path d="M142 108h20l4 16h-28z" fill="#0a637b"/>
                    <rect x="128" y="123" width="48" height="7" rx="3.5" fill="#085468"/>
                    <rect x="38" y="80" width="66" height="44" rx="6" fill="#fff" stroke="#0c7187" stroke-width="3"/>
                    <rect x="45" y="87" width="52" height="30" rx="3" fill="#d9f3ef"/>
                    <path d="M54 104l8-8 7 6 12-12" fill="none" stroke="#0c7187" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                    <rect x="28" y="123" width="86" height="7" rx="3.5" fill="#0c7187"/>
                    <g transform="rotate(8 230 100)">
                        <rect x="206" y="70" width="48" height="60" rx="8" fill="#fff" stroke="#14b8a6" stroke-width="3"/>
                        <circle cx="230" cy="80" r="3" fill="#14b8a6"/>
                        <rect x="214" y="90" width="12" height="12" rx="2" fill="#085468"/>
                        <rect x="234" y="90" width="12" height="12" rx="2" fill="#085468"/>
                        <rect x="214" y="110" width="12" height="12" rx="2" fill="#085468"/>
                        <rect x="236" y="112" width="4" height="4" fill="#085468"/>
                        <rect x="242" y="118" width="4" height="4" fill="#085468"/>
                        <rect x="236" y="120" width="4" height="4" fill="#085468"/>
                        <rect x="242" y="110" width="4" height="4" fill="#085468"/>
                    </g>
                    <circle cx="212" cy="30" r="13" fill="#14b8a6"/>
                    <path d="M206 30l4.5 4.5 8-9" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
        </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        <div class="row mf-kpi-row" id="invKpis">
            <div class="col-lg-3 col-6">
                <div class="mf-kpi">
                    <div class="mf-kpi-top">
                        <div>
                            <p class="mf-kpi-label">ใช้งานอยู่</p>
                            <h3 class="mf-kpi-value">{{ number_format($stats['active']) }}</h3>
                            <p class="mf-kpi-sub">{{ $pct($stats['active']) }}% ของทั้งหมด</p>
                        </div>
                        <span class="mf-kpi-icon is-success"><i class="fas fa-check-circle" aria-hidden="true"></i></span>
                    </div>
                    <button type="button" class="mf-kpi-link" data-kpi-filter="status" data-value="ใช้งาน">ดูเฉพาะที่ใช้งาน <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="mf-kpi">
                    <div class="mf-kpi-top">
                        <div>
                            <p class="mf-kpi-label">ไม่ใช้งาน</p>
                            <h3 class="mf-kpi-value">{{ number_format($stats['inactive']) }}</h3>
                            <p class="mf-kpi-sub">{{ $pct($stats['inactive']) }}% ของทั้งหมด</p>
                        </div>
                        <span class="mf-kpi-icon is-muted"><i class="fas fa-power-off" aria-hidden="true"></i></span>
                    </div>
                    <button type="button" class="mf-kpi-link" data-kpi-filter="status" data-value="ไม่ใช้งาน">ดูเฉพาะที่ไม่ใช้งาน <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="mf-kpi">
                    <div class="mf-kpi-top">
                        <div>
                            <p class="mf-kpi-label">รอจัดกลุ่มประเภท</p>
                            <h3 class="mf-kpi-value">{{ number_format($stats['ungrouped']) }}</h3>
                            <p class="mf-kpi-sub">{{ $stats['ungrouped'] ? 'ยังใช้ประเภทเดิม' : 'จัดกลุ่มครบแล้ว' }}</p>
                        </div>
                        <span class="mf-kpi-icon {{ $stats['ungrouped'] ? 'is-warning' : 'is-success' }}"><i class="fas fa-layer-group" aria-hidden="true"></i></span>
                    </div>
                    @if ($stats['ungrouped'])
                        @role('superadmin')
                            <a href="{{ route('inventory_types.regroup') }}" class="mf-kpi-link">ไปจัดกลุ่มประเภท <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                        @else
                            <button type="button" class="mf-kpi-link" data-kpi-filter="group" data-value="0">ดูรายการที่รอจัดกลุ่ม <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                        @endrole
                    @else
                        <span class="mf-kpi-link">ไม่มีรายการค้าง</span>
                    @endif
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="mf-kpi">
                    <div class="mf-kpi-top">
                        <div>
                            <p class="mf-kpi-label">แจ้งซ่อมค้าง</p>
                            <h3 class="mf-kpi-value">{{ number_format($stats['repairs']) }}</h3>
                            <p class="mf-kpi-sub">เครื่องที่ยังซ่อมไม่เสร็จ</p>
                        </div>
                        <span class="mf-kpi-icon {{ $stats['repairs'] ? 'is-warning' : 'is-success' }}"><i class="fas fa-tools" aria-hidden="true"></i></span>
                    </div>
                    <a href="{{ route('medfix') }}" class="mf-kpi-link">ดูรายการแจ้งซ่อม <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                </div>
            </div>
        </div>

        <div>
            {{-- 2.10.0: เดิมขาดคลาส card (ไม่มีพื้นการ์ด) --}}
            <div class="card card-primary">
                <div class="card-header mf-card-head">
                    <h3 class="card-title">ข้อมูลสินทรัพย์</h3>
                    <span class="mf-total">{{ number_format($inventory->count()) }} รายการในหน่วยของคุณ</span>
                </div>
                <!-- /.card-header -->
                <div class="card-body">
                    @include('inventorys._filters')
                    <table id="example1" class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="select-all" aria-label="เลือกทั้งหมด"></th>
                                <th>ลำดับ</th>
                                <th>ประเภทสินทรัพย์</th>
                                <th>ชื่อเครื่อง</th>
                                <th>MAC Address</th>
                                <th>เลขครุภัณฑ์</th>
                                <th>หน่วยผู้ใช้</th>
                                <th>แผนก</th>
                                <th>ผู้ถือครอง</th>
                                <th>สถานะการใช้งาน</th>
                                <th>วันที่ติดตั้ง</th>
                                <th>โครงการจัดซื้อ</th>
                                <th>ยี่ห้อ</th>
                                <th>รุ่น</th>
                                <th>รายละเอียดเพิ่มเติม</th>
                                <th>หมายเลขซีเรียล</th>
                                <th>CPU</th>
                                <th>ความเร็ว CPU (GHz)</th>
                                <th>RAM</th>
                                <th>ความจุ RAM (GB)</th>
                                <th>ประเภทหน่วยความจำ</th>
                                <th>ขนาดหน่วยความจำ</th>
                                <th>ระบบปฏิบัติการ</th>
                                <th>เวอร์ชัน OS</th>
                                <th>ลิขสิทธิ์ OS</th>
                                <th>เวอร์ชัน MS Office</th>
                                <th>ลิขสิทธิ์ MS Office</th>
                                <th>โปรแกรมป้องกันไวรัส</th>
                                <th>ลิขสิทธิ์โปรแกรมป้องกันไวรัส</th>
                                <th>เบอร์โทรติดต่อ</th>
                                <th>เบอร์โทรหน่วย</th>
                                <th>กลุ่มสินทรัพย์</th>
                                <th>เครือข่ายที่ใช้</th>
                                <th>ประเภทการใช้งาน</th>
                                <th>จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($inventory as $invs)
                                @php
                                    $ext = $extras[$invs->id] ?? null;
                                    $groupId = (int) ($ext?->type?->type_group ?? 0);
                                    $statusText = $invs->inv_status === null || $invs->inv_status === '' ? '' : ((int) $invs->inv_status === 1 ? 'ใช้งาน' : 'ไม่ใช้งาน');
                                    $holder = trim(implode(' ', array_filter([$invs->prefix, $invs->rec_fname, $invs->rec_lname])));
                                @endphp
                                <tr data-group="{{ $groupId }}" data-type="{{ $invs->inv_type }}" data-gong="{{ $invs->gong }}" data-panag="{{ $invs->panag }}"
                                    data-status="{{ $statusText }}" data-network="{{ $ext?->inv_network }}" data-usage="{{ $ext?->inv_usage_type }}">
                                    <td><input type="checkbox" class="row-select" value="{{ $invs->id }}" aria-label="เลือก {{ $invs->inv_name }}"></td>
                                    <td>{{ $loop->iteration }}</td>
                                    @php $typeLabel = $ext ? $ext->type_label : $invs->type_name; @endphp
                                    <td class="mf-type"><span class="mf-type-cell"><span class="mf-type-ic"><i class="fas fa-{{ \App\Support\InventoryTypeCatalog::icon($typeLabel) }}" aria-hidden="true"></i></span><span>{{ $typeLabel }}</span></span></td>
                                    {{-- ชื่อเครื่อง + ป้ายสถานะ (ส่งออก Excel/PDF เฉพาะชื่อ ผ่าน data-export) --}}
                                    <td class="mf-nowrap" data-export="{{ $invs->inv_name }}">
                                        <div class="mf-name">{{ $invs->inv_name }}</div>
                                        @if ($statusText !== '')
                                            <span class="mf-status {{ $statusText === 'ใช้งาน' ? 'is-on' : 'is-off' }}">{{ $statusText }}</span>
                                        @endif
                                    </td>
                                    {{-- MAC หลายค่าคั่นด้วย / → ตัดบรรทัดที่ / เท่านั้น ไม่ตัดกลางค่า --}}
                                    <td class="mf-code">{!! collect(explode('/', (string) $invs->inv_mac_address))->map(fn ($m) => '<span class="text-nowrap">' . e($m) . '</span>')->implode('/<wbr>') !!}</td>
                                    <td class="mf-code text-nowrap">{{ $invs->inv_rtaf_serial }}</td>
                                    <td>{{ $invs->gong }}</td>
                                    <td>{{ $invs->panag }}</td>
                                    <td>{{ $holder }}</td>
                                    <td>{{ $statusText }}</td>
                                    {{-- แสดง พ.ศ. · เรียงตามวันที่จริงด้วย data-order --}}
                                    <td data-order="{{ setupDateValid($invs->inv_setup_year) ? substr($invs->inv_setup_year, 0, 10) : '' }}">{{ setupDateValid($invs->inv_setup_year) ? dateToBeInput($invs->inv_setup_year) : 'ไม่ระบุ' }}</td>
                                    <td>{{ $invs->project_name }}</td>
                                    <td>{{ $invs->brand_name }}</td>
                                    <td>{{ $invs->inv_model }}</td>
                                    <td>{{ $invs->inv_detail }}</td>
                                    <td>{{ $invs->inv_serial_number }}</td>
                                    <td>{{ $invs->inv_cpu }}</td>
                                    <td>{{ $invs->inv_cpu_clock }}</td>
                                    <td>{{ $invs->inv_ram }}</td>
                                    <td>{{ $invs->inv_ram_speed }}</td>
                                    <td>{{ $invs->inv_storage_type }}</td>
                                    <td>{{ $invs->inv_storage_size }}</td>
                                    <td>{{ $invs->inv_os_type }}</td>
                                    <td>{{ $invs->inv_os_version }}</td>
                                    <td>{{ $invs->inv_os_copyright === null || $invs->inv_os_copyright === '' ? '' : ((int) $invs->inv_os_copyright === 1 ? 'มี' : 'ไม่มี') }}</td>
                                    <td>{{ $invs->inv_msoffice_version }}</td>
                                    <td>{{ $invs->inv_msoffice_copyright === null || $invs->inv_msoffice_copyright === '' ? '' : ((int) $invs->inv_msoffice_copyright === 1 ? 'มี' : 'ไม่มี') }}</td>
                                    <td>{{ $invs->inv_antivirus }}</td>
                                    <td>{{ $invs->inv_antivirus_copyright === null || $invs->inv_antivirus_copyright === '' ? '' : ((int) $invs->inv_antivirus_copyright === 1 ? 'มี' : 'ไม่มี') }}</td>
                                    <td>{{ $invs->rec_personal_tel }}</td>
                                    <td>{{ $invs->rec_org_tel }}</td>
                                    <td>{{ \App\Support\InventoryTypeCatalog::groupLabel($groupId ?: null) }}</td>
                                    <td>{{ $ext?->inv_network }}</td>
                                    <td>{{ $ext?->inv_usage_type }}</td>
                                    <td>
                                        <div class="mf-row-actions">
                                            <a href="{{ route('inventorys.edit', $invs->id) }}" class="btn btn-warning btn-sm">ตรวจสอบ/แก้ไข</a>
                                            <a href="{{ route('inventorys.qr', $invs->id) }}" class="btn btn-primary btn-sm" target="_blank" title="QR ของ {{ $invs->inv_name }}" aria-label="QR ของ {{ $invs->inv_name }}"><i class="fas fa-qrcode" aria-hidden="true"></i></a>
                                            <a href="{{ route('inventorys.destroy', $invs->id) }}" class="btn btn-danger btn-sm delete-btn" data-confirm-delete="true" title="ลบ {{ $invs->inv_name }}" aria-label="ลบ {{ $invs->inv_name }}"><i class="fas fa-trash-alt" aria-hidden="true"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <!-- /.card-body -->
            </div>
            <!-- /.card -->
        </div>
      </div>
    </section>
</div>



<!-- Delete Confirmation Modal -->
@endsection

@section('footer')
    <footer class="main-footer">
        <div class="float-right d-none d-sm-block">
            <b>Version</b> 3.2.0
        </div>
        <strong>&copy; 2014-2021 <a href="https://adminlte.io">AdminLTE.io</a>.</strong> All rights reserved.
    </footer>

    <!-- Control Sidebar -->
    <aside class="control-sidebar control-sidebar-dark">
        <!-- Control sidebar content goes here -->
    </aside>
    <!-- /.control-sidebar -->
@endsection



@section('scripts')
<script>
   $(function () {
    var selectedRows = {};

    // Select/Deselect all checkboxes
    $('#select-all').on('click', function() {
        var isChecked = this.checked;
        $('.row-select').each(function() {
            this.checked = isChecked;
            selectedRows[$(this).val()] = isChecked;
        });
    });

    // Handle checkbox state change
    $('#example1').on('change', '.row-select', function() {
        selectedRows[$(this).val()] = this.checked;
    });

    // ส่งออก: ช่องที่มี data-export ใช้ค่านั้น (เช่น ชื่อเครื่องไม่เอาป้ายสถานะ) · ช่องอื่นตัด HTML ออก
    function exportBody(data, row, col, node) {
        var v = node && node.getAttribute ? node.getAttribute('data-export') : null;
        return v !== null ? v : $('<div>').html(data).text().replace(/\s+/g, ' ').trim();
    }

    var table = $('#example1').DataTable({
        "paging": true,
        "lengthChange": false,
        "searching": true,
        "pageLength": 10,
        "ordering": false,
        "info": true,
        "autoWidth": false,
        "responsive": true,
        "processing": true,
        "stateSave": true,
        "deferRender":true,
        "deferLoading": 0,
        // 2.10.0: ใช้ช่องค้นหาในแถบตัวกรองแทนช่องของ DataTables · ปุ่มส่งออกย้ายไปแถบผลลัพธ์
        "dom": "<'row'<'col-12'tr>><'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        "language": {
            "info": "แสดง _START_–_END_ จาก _TOTAL_ รายการ",
            "infoFiltered": "",
            "infoEmpty": "ไม่มีรายการ",
            "zeroRecords": "ไม่พบสินทรัพย์ที่ตรงกับตัวกรอง <button type=\"button\" class=\"btn btn-link btn-sm p-0 align-baseline js-clear-all\">ล้างตัวกรองทั้งหมด</button>",
            "emptyTable": "ยังไม่มีสินทรัพย์ในหน่วยของคุณ <a href=\"{{ route('inventorys.create') }}\">เพิ่มบัญชีสินทรัพย์</a>"
        },

        // 0 เลือก · 1 ลำดับ · 2 ประเภท · 3 ชื่อเครื่อง · 4 MAC · 5 เลขครุภัณฑ์ · 6 หน่วยผู้ใช้ · 7 แผนก · 8 ผู้ถือครอง (แสดงบนจอ)
        // 9 สถานะ ... 33 ประเภทการใช้งาน (ซ่อนบนจอ แต่ส่งออก Excel ได้) · 34 ปุ่ม
        // 2.10.0: จอแคบ (เช่น 1366) ให้คอลัมน์ที่สำคัญน้อยพับลงแถวย่อยก่อน — ปุ่มจัดการ/ช่องเลือก/ชื่อเครื่อง อยู่จนสุดท้าย
        "columns": [
            { "visible": true, "responsivePriority": 1 },
            { "visible": true, "responsivePriority": 9 },
            { "visible": true, "responsivePriority": 3 },
            { "visible": true, "responsivePriority": 2 },
            { "visible": true, "responsivePriority": 8 },
            { "visible": true, "responsivePriority": 4 },
            { "visible": true, "responsivePriority": 6 },
            { "visible": true, "responsivePriority": 7 },
            { "visible": true, "responsivePriority": 5 },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": false },
            { "visible": true, "responsivePriority": 1 }
        ],
    "buttons": [
    {
        extend: 'excel',
        text: '<i class="far fa-file-excel" aria-hidden="true"></i> ส่งออก Excel',
        className: 'btn-sm',
        exportOptions: {
            format: { body: exportBody },
            columns: ':not(:first-child):not(:last-child)' // Exclude the last column (actions)
        }
    },
    {
        extend: 'pdfHtml5',
        text: '<i class="far fa-file-pdf" aria-hidden="true"></i> ส่งออก PDF',
        className: 'btn-sm',
        orientation: 'landscape',
        pageSize: 'A4',
        title: '',
        filename: 'รายงานบัญชีสินทรัพย์', // ✅ ชื่อไฟล์ PDF ที่จะดาวน์โหลด
        exportOptions: {
            format: { body: exportBody },
            // ✅ เลือกเฉพาะคอลัมน์สำคัญให้พอดีกระดาษ A4 แนวนอน
            // 1=ลำดับ, 2=ประเภทสินทรัพย์, 3=ชื่อเครื่อง, 4=macaddress, 5=เลขครุภัณฑ์,
            // 6=หน่วยผู้ใช้, 7=แผนก, 8=ผู้ถือครอง, 9=สถานะ, 10=วันที่ติดตั้ง
            columns: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10]
        },
    customize: function (doc) {
    // ✅ ลด margin ของกระดาษให้กว้างขึ้น
    doc.pageMargins = [20, 40, 20, 40];

    doc.defaultStyle = {
        font: 'THSarabunNew',
        fontSize: 11,
        alignment: 'center'
    };

    doc.content.unshift({
        text: 'รายงานบัญชีสินทรัพย์',
        fontSize: 22,
        bold: true,
        alignment: 'center',
        margin: [0, 0, 0, 15]
    });

    // ✅ กำหนดความกว้างคอลัมน์ให้พอดี A4 แนวนอน (รวม ~800pt)
    doc.content[1].table.widths = [
        25,   // ลำดับ
        '*',  // ประเภทสินทรัพย์
        60,   // ชื่อเครื่อง
        75,   // macaddress
        65,   // เลขครุภัณฑ์
        60,   // หน่วยผู้ใช้
        60,   // แผนก
        95,   // ผู้ถือครอง
        45,   // สถานะ
        55    // วันที่ติดตั้ง
    ];

    doc.content[1].layout = {
        hLineWidth: function (i) { return (i === 1) ? 0.5 : 0.3; },
        vLineWidth: function () { return 0.2; },
        hLineColor: function () { return '#aaa'; },
        vLineColor: function () { return '#aaa'; },
        paddingLeft: function () { return 3; },
        paddingRight: function () { return 3; },
        paddingTop: function () { return 3; },
        paddingBottom: function () { return 3; },
    };

    doc.content[1].alignment = 'center';

    // ✅ ปรับ style header
    var tableBody = doc.content[1].table.body;
    if (tableBody[0]) {
        tableBody[0].forEach(function (cell) {
            cell.fillColor = '#2c3e50';
            cell.color = '#ffffff';
            cell.bold = true;
            cell.fontSize = 11;
        });
    }

    // ✅ ลดขนาดฟอนต์ของเซลล์ข้อมูล + word wrap
    for (var r = 1; r < tableBody.length; r++) {
        tableBody[r].forEach(function (cell) {
            if (typeof cell === 'object') {
                cell.fontSize = 10;
                cell.noWrap = false;
            }
        });
    }

    // ✅ เพิ่มลายเซ็นท้ายเอกสาร
    doc.content.push({
        alignment: 'right',
        margin: [0, 40, 20, 0],
        fontSize: 12,
        font: 'THSarabunNew',
        table: {
            body: [[{
                text: `(ลงชื่อ) ................................................................  (เจ้าหน้าที่ตรวจสอบ)\n` +
                `ตำแหน่ง ........................................................... \n` +
                `............/............./.............(ว/ด/ป)`,
                alignment: 'center',
                fontSize: 12,
                lineHeight: 1.3,
                border: [false, false, false, false]
            }]]
        },
        layout: 'noBorders'
    });
}
    }
    ],

        "initComplete": function() {
            $('.content').show();      // Show the content after DataTable is fully loaded
        }
    });

    table.buttons().container().appendTo('#invExport');

    // ====== ตัวกรอง (2.10.0): แท็บกลุ่ม + ค้นหา + ตัวกรองหลัก/เพิ่มเติม + ป้ายตัวกรองที่ใช้อยู่ + ตัวเลขตามข้อมูลจริง ======
    var FILTER_KEY = 'medfix.inventory.filters';
    var $selects = $('#invFilters select[data-filter]');
    var $tabs = $('#fGroup .mf-seg-item');
    var LABELS = { group: 'กลุ่ม', type: 'ประเภท', gong: 'หน่วย', panag: 'แผนก', status: 'สถานะ', network: 'เครือข่าย', usage: 'การใช้งาน' };
    var ADVANCED = ['network', 'usage'];
    var KEYS = Object.keys(LABELS);

    // เก็บชื่อเดิมของตัวเลือก (ก่อนเติมจำนวนต่อท้าย)
    $selects.find('option').each(function () { $(this).attr('data-label', $(this).text().trim()); });

    // ข้อมูลของทุกแถว (รวมแถวที่อยู่หน้าอื่น) สำหรับนับจำนวน — ข้อความค้นหารวมคอลัมน์ที่ซ่อนด้วย เหมือนช่องค้นหาของตาราง
    var rowsMeta = [];
    table.rows().every(function () {
        var d = this.data(), parts = $.map(Array.isArray(d) ? d : $.map(d, function (x) { return [x]; }), function (x) {
            return x !== null && typeof x === 'object' ? (x.display || '') : x;
        });
        var tr = this.node(), text = $('<div>').html(parts.join(' ')).text().toLowerCase();
        rowsMeta.push({ d: tr.dataset, text: text });
    });

    function current() {
        var v = { group: String($tabs.filter('.is-active').data('value') ?? '') };
        $selects.each(function () { v[$(this).data('filter')] = this.value; });
        return v;
    }
    function matches(d, v, except) {
        for (var i = 0; i < KEYS.length; i++) {
            var k = KEYS[i];
            if (k !== except && v[k] && String(d[k] || '') !== v[k]) return false;
        }
        return true;
    }
    function textMatch(text, q) {
        if (!q) return true;
        return q.split(/\s+/).every(function (w) { return !w || text.indexOf(w) !== -1; });
    }
    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'example1') return true;
        var tr = settings.aoData[dataIndex].nTr;
        return !tr || matches(tr.dataset, current(), null);
    });

    // ตัวเลือกลูกตามตัวแม่: ประเภทตามกลุ่ม, แผนกตามหน่วย
    function cascade($child, parentVal, attr) {
        $child.find('option[value!=""]').each(function () {
            var ok = parentVal === '' || String($(this).data(attr)) === parentVal;
            $(this).prop('hidden', !ok).prop('disabled', !ok);
        });
        $child.find('optgroup').each(function () {
            $(this).prop('hidden', $(this).children('option:not([hidden])').length === 0);
        });
        if ($child.find('option:selected').prop('disabled')) $child.val('');
    }

    // นับจำนวนต่อแท็บ/ตัวเลือก ตามตัวกรองช่องอื่น + คำค้นหา (เลือกแล้วได้กี่รายการ เห็นก่อนกด)
    function refreshCounts(v) {
        var q = ($('#fSearch').val() || '').trim().toLowerCase();
        var pool = rowsMeta.filter(function (r) { return textMatch(r.text, q); });
        function tally(key) {
            var c = {}, all = 0;
            pool.forEach(function (r) { if (matches(r.d, v, key)) { all++; var x = String(r.d[key] || ''); c[x] = (c[x] || 0) + 1; } });
            c[''] = all;
            return c;
        }
        var g = tally('group');
        $tabs.each(function () { $(this).find('.mf-count').text((g[String($(this).data('value') ?? '')] || 0).toLocaleString()); });
        $selects.each(function () {
            var key = $(this).data('filter'), c = tally(key);
            $(this).find('option[value!=""]').each(function () {
                $(this).text($(this).attr('data-label') + ' (' + (c[this.value] || 0).toLocaleString() + ')');
            });
        });
    }

    function chipText(k, v) {
        if (k === 'group') return $tabs.filter('[data-value="' + v[k] + '"]').clone().children().remove().end().text().trim();
        return $selects.filter('[data-filter="' + k + '"]').find('option:selected').attr('data-label');
    }
    function renderChips(v) {
        var $c = $('#fChips').empty();
        KEYS.forEach(function (k) {
            if (!v[k]) return;
            var label = LABELS[k] + ': ' + chipText(k, v);
            $('<span class="mf-chip">').text(label).append(
                $('<button type="button">').attr({ 'data-key': k, 'aria-label': 'เอาตัวกรอง ' + label + ' ออก', title: 'เอาออก' })
                    .html('<i class="fas fa-times" aria-hidden="true"></i>')
            ).appendTo($c);
        });
        var q = ($('#fSearch').val() || '').trim();
        if (q) {
            $('<span class="mf-chip">').text('ค้นหา: ' + q).append(
                $('<button type="button" data-key="search">').attr({ 'aria-label': 'ล้างคำค้นหา', title: 'เอาออก' }).html('<i class="fas fa-times" aria-hidden="true"></i>')
            ).appendTo($c);
        }
        return $c.children().length;
    }

    function setGroup(val) {
        $tabs.each(function () {
            var on = String($(this).data('value') ?? '') === String(val);
            $(this).toggleClass('is-active', on).attr('aria-pressed', on ? 'true' : 'false');
        });
    }

    function apply(save) {
        cascade($('#fType'), current().group, 'group');
        cascade($('#fPanag'), $('#fGong').val(), 'gong');
        var v = current();
        table.draw();
        var shown = table.rows({ search: 'applied' }).count(), total = table.rows().count();
        var chips = renderChips(v);
        $('#fSummary').html(chips
            ? 'พบ <b>' + shown.toLocaleString() + '</b> จาก ' + total.toLocaleString() + ' รายการ'
            : 'ทั้งหมด <b>' + total.toLocaleString() + '</b> รายการ');
        $('#fClear').prop('hidden', chips === 0);
        $selects.each(function () { $(this).closest('.mf-field').toggleClass('is-set', !!this.value); });
        var adv = ADVANCED.filter(function (k) { return v[k]; }).length;
        $('#fMoreCount').text(adv).toggleClass('is-hidden', adv === 0);
        refreshCounts(v);
        if (save) { try { localStorage.setItem(FILTER_KEY, JSON.stringify(v)); } catch (e) {} }
    }

    function toggleMore(open) {
        $('#fMore').prop('hidden', !open);
        $('#fMoreToggle').attr('aria-expanded', open ? 'true' : 'false');
    }

    // คืนค่าตัวกรองครั้งก่อน (เฉพาะค่าที่ยังมีอยู่ในตัวเลือก)
    try {
        var saved = JSON.parse(localStorage.getItem(FILTER_KEY) || '{}');
        if (saved.group && $tabs.filter('[data-value="' + CSS.escape(saved.group) + '"]').length) setGroup(saved.group);
        $selects.each(function () { var k = $(this).data('filter'); if (saved[k] && $(this).find('option[value="' + CSS.escape(saved[k]) + '"]').length) this.value = saved[k]; });
        if (ADVANCED.some(function (k) { return saved[k]; })) toggleMore(true);
    } catch (e) {}
    $('#fSearch').val(table.search());

    $tabs.on('click', function () { setGroup($(this).data('value') ?? ''); apply(true); });
    $selects.on('change', function () { apply(true); });
    var searchTimer;
    $('#fSearch').on('input search', function () {
        var q = this.value;
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { table.search(q); apply(false); }, 200);
    });
    $('#fMoreToggle').on('click', function () { toggleMore($('#fMore').prop('hidden')); });
    $('#fChips').on('click', 'button[data-key]', function () {
        var k = $(this).data('key');
        if (k === 'search') { $('#fSearch').val(''); table.search(''); }
        else if (k === 'group') setGroup('');
        else $selects.filter('[data-filter="' + k + '"]').val('');
        apply(true);
    });
    function clearAll() { setGroup(''); $selects.val(''); $('#fSearch').val(''); table.search(''); apply(true); }
    $('#fClear').on('click', clearAll);
    // การ์ดสรุปบนหัวหน้า → กรองรายการ แล้วเลื่อนลงไปที่ตาราง
    $('#invKpis').on('click', '[data-kpi-filter]', function () {
        var k = $(this).data('kpi-filter'), val = String($(this).data('value'));
        if (k === 'group') setGroup(val); else $selects.filter('[data-filter="' + k + '"]').val(val);
        apply(true);
        var top = $('#invFilters').offset().top - 70;
        $('html, body').animate({ scrollTop: top }, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 250);
    });
    $('#example1').on('click', '.js-clear-all', clearAll);
    apply(false);

    // ====== เลือกหลายแถว → พิมพ์ QR (ปุ่มบอกจำนวนที่เลือก) ======
    function refreshSelection() {
        var n = $('.row-select:checked').length;
        $('#sendSelected').prop('disabled', n === 0).attr('title', n ? 'พิมพ์ QR ' + n + ' รายการ' : 'ติ๊กเลือกแถวในตารางก่อน');
        $('#selCount').text(n).toggleClass('is-hidden', n === 0);
    }
    $('#example1').on('change', '.row-select, #select-all', refreshSelection);
    $('#select-all').on('click', refreshSelection);

    $('#sendSelected').on('click', function () {
        var selected = $('.row-select:checked').map(function () { return this.value; }).get();
        if (!selected.length) return;
        // ไปหน้าพิมพ์ QR โดยตรง (หน้าปลายทางตรวจสิทธิ์ตามหน่วยเองอยู่แล้ว) · เดิมยิง AJAX ไปโดเมนตายตัว
        window.open('{{ route('inventorys.mulqr') }}?ids=' + selected.join(','), '_blank');
    });

    // ล้างการเลือกเมื่อเปลี่ยนหน้า/เรียง/ค้นหา (กันพิมพ์ QR แถวที่มองไม่เห็น)
    table.on('draw', function () {
        $('#example1 input[type="checkbox"]').prop('checked', false);
        refreshSelection();
    });
});

</script>


@endsection
