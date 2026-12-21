@extends('layouts.adminlte')

{{-- 2.12.6: หน้านี้แสดงข้อผิดพลาดในฟอร์มเอง ไม่ต้องขึ้นป๊อปอัปซ้ำ --}}
@section('inline-errors', '1')

@section('title', 'นำเข้าไฟล์')

@section('style')
    @include('inventory_import._style')
@endsection

@section('content')
    @php
        $required = collect($columns)->filter(fn ($c) => $c[2])->pluck(0);
    @endphp
    <div class="content-wrapper">
        <x-page-hero art="import">
            <x-slot:title>นำเข้าไฟล์</x-slot:title>
            <x-slot:crumbs>
                <li class="breadcrumb-item"><a href="/dashboard">แดชบอร์ด</a></li>
                <li class="breadcrumb-item"><a href="/inventorys_index">รายการบัญชีสินทรัพย์</a></li>
                <li class="breadcrumb-item active">นำเข้าไฟล์</li>
            </x-slot:crumbs>
            <x-slot:sub>นำข้อมูลจาก <strong>แบบฟอร์มสำรวจเครื่องคอมพิวเตอร์</strong> เข้าบัญชีสินทรัพย์ — ตรวจตัวอย่างได้ก่อนบันทึกจริงทุกครั้ง</x-slot:sub>
        </x-page-hero>

        <section class="content">
            <div class="container-fluid">
                @if (session('importGone'))
                    {{-- 2.15.14: กลับมาที่หน้าตัวอย่างหลังนำเข้าแล้ว (Back/F5) --}}
                    <div class="alert alert-info d-flex align-items-start" id="impGone" role="status">
                        <i class="fas fa-info-circle mr-2 mt-1" aria-hidden="true"></i>
                        <div>{{ session('importGone') }} · <a href="{{ route('inventorys.index') }}">ไปที่รายการบัญชีสินทรัพย์</a></div>
                    </div>
                @endif
                @if ($r = session('importResult'))
                    <div class="card card-outline card-success">
                        <div class="card-header"><h3 class="card-title"><i class="fas fa-check-circle text-success mr-1"></i> นำเข้าเรียบร้อย</h3></div>
                        <div class="card-body">
                            <div class="row">
                                @foreach ([
                                    ['อัปเดตของเดิม', $r['updated'], 'fa-sync-alt text-info'],
                                    ['เพิ่มใหม่', $r['created'], 'fa-plus-circle text-success'],
                                    ['ข้าม', $r['skipped'], 'fa-forward text-warning'],
                                    ['ของเดิมที่ไม่อยู่ในไฟล์ (คงไว้)', $r['not_in_file'], 'fa-shield-alt text-secondary'],
                                ] as [$label, $n, $icon])
                                    <div class="col-6 col-lg-3 mb-2">
                                        <div class="imp-stat"><i class="fas {{ $icon }}" aria-hidden="true"></i>
                                            <div class="n">{{ number_format($n) }}</div><div class="l">{{ $label }}</div></div>
                                    </div>
                                @endforeach
                            </div>
                            <p class="mb-0 text-muted">แถวในไฟล์ {{ number_format($r['rows']) }} · ยี่ห้อใหม่ {{ $r['brands'] }} · โครงการใหม่ {{ $r['projects'] }}
                                · <a href="{{ route('inventorys.index') }}">ไปที่รายการบัญชีสินทรัพย์ <i class="fas fa-arrow-right"></i></a></p>
                        </div>
                    </div>
                @endif

                @include('inventory_import._steps', ['step' => 1])

                <div class="row">
                    {{-- อัปโหลด --}}
                    <div class="col-lg-7 mb-3">
                        <div class="card h-100 mb-0">
                            <div class="card-header"><h3 class="card-title"><i class="fas fa-upload mr-1"></i> เลือกไฟล์</h3></div>
                            <div class="card-body">
                                <form action="{{ route('inventory_import.upload') }}" method="POST" enctype="multipart/form-data" id="impForm">
                                    @csrf
                                    <label class="imp-drop d-block mb-3" id="impDrop" for="file">
                                        <div class="imp-drop-icon"><i class="fas fa-file-excel" aria-hidden="true"></i></div>
                                        <div class="imp-hint">
                                            <div class="font-weight-bold">ลากไฟล์มาวางที่นี่ หรือคลิกเพื่อเลือกไฟล์</div>
                                            <div class="text-muted small">.xlsx (อ่านแผ่นงาน COMPUTER) หรือ .csv แบบ UTF-8 · ไม่เกิน 10 MB</div>
                                        </div>
                                        <div class="imp-file" id="impFileName" aria-live="polite"></div>
                                        <input type="file" name="file" id="file" accept=".xlsx,.csv" required>
                                    </label>
                                    @error('file')
                                        <div class="alert alert-danger py-2"><i class="fas fa-exclamation-triangle mr-1"></i>{{ $message }}</div>
                                    @enderror
                                    <div class="alert alert-danger py-2 d-none" id="impClientError" role="alert"></div>
                                    <button type="submit" class="btn btn-primary btn-lg btn-block" id="impSubmit" disabled>
                                        <span class="label">อัปโหลดและดูตัวอย่าง <i class="fas fa-arrow-right ml-1"></i></span>
                                    </button>
                                    <p class="text-muted small text-center mt-2 mb-0"><i class="fas fa-lock mr-1"></i>ขั้นนี้ยังไม่บันทึกอะไรลงระบบ ไฟล์ที่อัปโหลดจะถูกลบเองภายใน 1 วัน</p>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- ไฟล์ต้องเป็นแบบไหน --}}
                    <div class="col-lg-5 mb-3">
                        <div class="card h-100 mb-0">
                            <div class="card-header"><h3 class="card-title"><i class="fas fa-clipboard-check mr-1"></i> ไฟล์ต้องเป็นแบบนี้</h3></div>
                            <div class="card-body">
                                <ul class="imp-check">
                                    <li><i class="fas fa-check-circle" aria-hidden="true"></i><span>ใช้ <strong>แบบฟอร์มสำรวจเครื่องคอมพิวเตอร์</strong> ฉบับเดียวกับที่ส่งให้หน่วย</span></li>
                                    <li><i class="fas fa-check-circle" aria-hidden="true"></i><span>ไฟล์ .xlsx ต้องมีแผ่นงานชื่อ <strong>COMPUTER</strong> (แผ่นอื่นระบบไม่อ่าน)</span></li>
                                    <li><i class="fas fa-check-circle" aria-hidden="true"></i><span>หัวตารางอยู่ใน 15 แถวแรก และต้องมีคอลัมน์:<br>
                                        @foreach ($required as $col)<span class="imp-chip">{{ $col }}</span>@endforeach</span></li>
                                    <li><i class="fas fa-check-circle" aria-hidden="true"></i><span>1 แถว = เครื่อง 1 เครื่อง · ควรมี Serial หรือ MAC หรือชื่อเครื่องอย่างน้อย 1 ช่อง</span></li>
                                    <li><i class="fas fa-check-circle" aria-hidden="true"></i><span>ถ้าบันทึกเป็น CSV ให้เลือก <strong>CSV UTF-8</strong> ภาษาไทยจะไม่เพี้ยน</span></li>
                                </ul>
                                <a href="{{ route('inventory_import.template') }}" class="btn btn-primary btn-lg btn-block mt-3">
                                    <i class="fas fa-file-excel mr-1"></i> ดาวน์โหลดแม่แบบ (Excel)
                                </a>
                                <small class="text-muted d-block mt-2" id="templateHint">มีแถวตัวอย่างสีเทา (ระบบข้ามให้เอง) · หัวสีส้ม = ใช้จับคู่เครื่องเดิม · คำอธิบายทุกช่องอยู่ที่แผ่น "วิธีกรอก"</small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ระบบจะทำอะไร --}}
                <h2 class="h5 font-weight-bold mt-2 mb-3">ระบบจะทำอะไรกับข้อมูล</h2>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="imp-rule"><div class="imp-rule-icon imp-ic-info"><i class="fas fa-sync-alt"></i></div>
                            <h3>เจอเครื่องเดิม → อัปเดต</h3>
                            <p>จับคู่ด้วย <strong>Serial → MAC → ชื่อเครื่อง</strong> ตามลำดับ อัปเดตเฉพาะช่องที่ไฟล์มีค่า ช่องว่างในไฟล์ไม่ลบของเดิม และไม่ย้ายหน่วย</p></div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="imp-rule"><div class="imp-rule-icon imp-ic-ok"><i class="fas fa-plus"></i></div>
                            <h3>ไม่เจอ → เพิ่มใหม่</h3>
                            <p>ใช้หน่วยตามที่จับคู่ในหน้าตัวอย่าง · ยี่ห้อหรือโครงการที่ยังไม่มีในระบบจะสร้างให้ · ประเภทที่ไม่ตรงรายการจะเป็น "อื่นๆ"</p></div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="imp-rule"><div class="imp-rule-icon imp-ic-warn"><i class="fas fa-shield-alt"></i></div>
                            <h3>ไม่ลบของเดิม</h3>
                            <p>เครื่องในระบบที่ไม่อยู่ในไฟล์จะคงไว้ตามเดิม · แถวที่ระบุตัวเครื่องไม่ได้หรือข้อมูลซ้ำในไฟล์จะถูกข้าม พร้อมบอกเหตุผล</p></div>
                    </div>
                </div>

                <div class="card collapsed-card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-columns mr-1"></i> คอลัมน์ในไฟล์ → ช่องในระบบ</h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse" aria-label="แสดง/ซ่อน"><i class="fas fa-plus"></i></button></div>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-sm mb-0 imp-table-cols">
                            <thead><tr><th>คอลัมน์ในไฟล์</th><th>ช่องในระบบ / หมายเหตุ</th><th>ตัวอย่าง</th></tr></thead>
                            <tbody>
                                @foreach ($columns as [$col, $example, $req, $note])
                                    <tr>
                                        <td>{{ $col }} @if ($req)<span class="badge badge-info">ต้องมี</span>@endif</td>
                                        <td>{{ $note }}</td>
                                        <td class="text-muted">{{ $example }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card collapsed-card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-magic mr-1"></i> ระบบปรับค่าให้อัตโนมัติ</h3>
                        <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse" aria-label="แสดง/ซ่อน"><i class="fas fa-plus"></i></button></div>
                    </div>
                    <div class="card-body">
                        <ul class="mb-0">
                            <li>MAC ที่พิมพ์ตัว O แทนเลข 0 แก้ให้ · หลาย MAC ในช่องเดียวคั่นด้วย /</li>
                            <li>ปี 61 / 2561 / 2018 / วันที่ใน Excel → ปี ค.ศ. เดียวกัน</li>
                            <li>ชื่อ OS, ยี่ห้อ, โปรแกรมป้องกันไวรัส ที่สะกดต่างกันรวมเป็นชื่อเดียว (เช่น Acer / ACER)</li>
                            <li>Desktop / Labtop จัดประเภทตามรุ่น CPU · ประเภทที่ไม่ตรงรายการเป็น "อื่นๆ: ชื่อเดิม"</li>
                            <li>ค่าที่ผิดรูปแบบ (เช่น RAM DDR9) จะไม่นำเข้า และแสดงเลขแถวให้ตรวจในหน้าตัวอย่าง</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('scripts')
<script>
(function () {
    var drop = document.getElementById('impDrop');
    var input = document.getElementById('file');
    var nameBox = document.getElementById('impFileName');
    var btn = document.getElementById('impSubmit');
    var err = document.getElementById('impClientError');
    var form = document.getElementById('impForm');
    var MAX = 10 * 1024 * 1024;

    function check() {
        var f = input.files && input.files[0];
        err.classList.add('d-none');
        drop.classList.toggle('has-file', !!f);
        if (!f) { btn.disabled = true; nameBox.textContent = ''; return; }
        nameBox.textContent = f.name + ' · ' + (f.size / 1024 / 1024).toFixed(2) + ' MB';
        var ok = /\.(xlsx|csv)$/i.test(f.name) && f.size <= MAX;
        if (!ok) {
            err.textContent = f.size > MAX ? 'ไฟล์ใหญ่เกิน 10 MB' : 'รองรับเฉพาะไฟล์ .xlsx หรือ .csv';
            err.classList.remove('d-none');
        }
        btn.disabled = !ok;
    }
    input.addEventListener('change', check);
    ['dragenter', 'dragover'].forEach(function (e) { drop.addEventListener(e, function (ev) { ev.preventDefault(); drop.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (e) { drop.addEventListener(e, function () { drop.classList.remove('is-over'); }); });
    drop.addEventListener('drop', function (ev) {
        ev.preventDefault();
        if (ev.dataTransfer && ev.dataTransfer.files.length) { input.files = ev.dataTransfer.files; check(); }
    });
    form.addEventListener('submit', function () {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border mr-1" role="status" aria-hidden="true"></span> กำลังอ่านไฟล์…';
    });
})();
</script>
@endsection
