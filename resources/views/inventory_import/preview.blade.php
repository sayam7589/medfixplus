@extends('layouts.adminlte')

@section('title', 'ตรวจตัวอย่าง — นำเข้าไฟล์')

@section('style')
    @include('inventory_import._style')
@endsection

@section('content')
    @php
        $depLabel = fn ($d) => trim(collect([$d->gong, $d->fay, $d->panag])->filter()->implode(' / ') . ($d->short_name ? " ({$d->short_name})" : ''));
        $unmapped = collect($unitMap)->filter(fn ($id) => !$id)->count();
    @endphp
    <div class="content-wrapper">
        <x-page-hero :back="route('inventory_import.index', [], false)" icon="file-import" :compact="true">
            <x-slot:title>ตรวจตัวอย่างก่อนนำเข้า</x-slot:title>
            <x-slot:crumbs>
                <li class="breadcrumb-item"><a href="{{ route('inventory_import.index') }}">นำเข้าไฟล์</a></li>
                <li class="breadcrumb-item active">ตัวอย่าง</li>
            </x-slot:crumbs>
            <x-slot:sub><i class="fas fa-file-excel mr-1"></i>{{ $fileName }} · <strong>ยังไม่ได้บันทึกอะไรลงระบบ</strong></x-slot:sub>
        </x-page-hero>

        <section class="content">
            <div class="container-fluid">
                {{-- 2.9.5: ผลทดลองนำเข้า / นำเข้าไม่สำเร็จ --}}
                @if (session('importError'))
                    <div class="alert alert-danger d-flex align-items-start" id="impError" role="alert">
                        <i class="fas fa-times-circle mr-2 mt-1"></i>
                        <div><strong>{{ session('importError') }}</strong>
                            <div class="small">แจ้งทีมพร้อมข้อความนี้ได้เลย · ไฟล์ที่อัปโหลดยังอยู่ แก้แล้วกดทดลองใหม่ได้</div></div>
                    </div>
                @endif
                @if (session('importCheck'))
                    @php($chk = session('importCheck'))
                    <div class="alert alert-success d-flex align-items-start" id="impCheckOk" role="status">
                        <i class="fas fa-check-circle mr-2 mt-1"></i>
                        <div><strong>ทดลองกับฐานข้อมูลจริงผ่าน (ยังไม่ได้บันทึกอะไร)</strong>
                            <div class="small">อัปเดต {{ number_format($chk['updated']) }} · เพิ่มใหม่ {{ number_format($chk['created']) }}
                                · ยี่ห้อใหม่ {{ number_format($chk['brands']) }} · โครงการใหม่ {{ number_format($chk['projects']) }} — กด "ยืนยันนำเข้า" เพื่อบันทึกจริง</div></div>
                    </div>
                @endif
                @include('inventory_import._steps', ['step' => 2])

                <div class="row">
                    @foreach ([
                        ['แถวในไฟล์', $plan['rows'], 'fa-file-alt text-secondary'],
                        ['อัปเดตของเดิม', count($plan['update']), 'fa-sync-alt text-info'],
                        ['เพิ่มใหม่', count($plan['create']), 'fa-plus-circle text-success'],
                        ['ข้าม (ดูเหตุผลข้อ 5)', count($plan['skip']), 'fa-forward text-warning'],
                        ['ของเดิมที่ไม่อยู่ในไฟล์ (คงไว้)', $plan['not_in_file'], 'fa-shield-alt text-secondary'],
                    ] as [$label, $n, $icon])
                        <div class="col-6 col-md mb-3">
                            <div class="imp-stat"><i class="fas {{ $icon }}" aria-hidden="true"></i>
                                <div class="n">{{ number_format($n) }}</div><div class="l">{{ $label }}</div></div>
                        </div>
                    @endforeach
                </div>

                @if ($unmapped)
                    <div class="alert alert-warning"><i class="fas fa-exclamation-triangle mr-1"></i>
                        ยังมี <strong>{{ $unmapped }} หน่วย</strong> ที่ไม่ได้จับคู่ — เครื่องใหม่ของหน่วยนั้นจะถูกข้าม เลือกหน่วยในข้อ 1 แล้วกด "บันทึกการจับคู่หน่วย" ก่อนยืนยัน</div>
                @endif

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">1. จับคู่หน่วยในไฟล์ กับ หน่วยในระบบ</h3>
                        @if ($unmapped)<span class="badge badge-warning ml-2">ยังไม่จับคู่ {{ $unmapped }} หน่วย</span>@endif
                    </div>
                    <form action="{{ route('inventory_import.units', $token) }}" method="POST">
                        @csrf
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>หน่วยในไฟล์</th><th class="text-right">แถว</th><th style="min-width:280px">หน่วยในระบบ (ใช้กับรายการที่เพิ่มใหม่)</th></tr></thead>
                                <tbody>
                                    @foreach (array_keys($unitMap) as $i => $unit)
                                        <tr>
                                            <td>{{ $unit }}</td>
                                            <td class="text-right">{{ number_format($plan['units'][$unit] ?? 0) }}</td>
                                            <td>
                                                <select name="units[{{ $i }}]" class="form-control form-control-sm" aria-label="หน่วยในระบบของ {{ $unit }}">
                                                    <option value="">-- ไม่นำเข้าแถวใหม่ของหน่วยนี้ --</option>
                                                    @foreach ($departments as $d)
                                                        <option value="{{ $d->id }}" @selected((int) $unitMap[$unit] === $d->id)>{{ $depLabel($d) }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-outline-primary btn-sm">บันทึกการจับคู่หน่วย แล้วคำนวณใหม่</button>
                            <small class="text-muted ml-2">ระบบเดาให้จากชื่อกอง — ตรวจก่อนนำเข้า · รายการที่อัปเดตของเดิมจะไม่ถูกย้ายหน่วย</small>
                        </div>
                    </form>
                </div>

                {{-- 2.13.0: จับคู่ยี่ห้อ/โครงการในไฟล์ กับของในระบบ (เดิมสร้างใหม่ทุกชื่อที่ไม่ตรงตัว → โครงการซ้ำ) --}}
                <div class="card" id="impMapping">
                    <div class="card-header">
                        <h3 class="card-title">2–3. จับคู่ยี่ห้อและโครงการในไฟล์ กับ ของในระบบ</h3>
                        <span class="badge badge-light ml-2">จะสร้างยี่ห้อใหม่ {{ count($plan['new_brands']) }} · โครงการใหม่ {{ count($plan['new_projects']) }}</span>
                    </div>
                    <form action="{{ route('inventory_import.mapping', $token) }}" method="POST">
                        @csrf
                        <div class="card-body pb-0">
                            <p class="text-muted small mb-2"><i class="fas fa-info-circle mr-1"></i>เฉพาะชื่อที่ไม่ตรงกับในระบบทุกตัวอักษร · ระบบเดาให้แล้ว (ชื่อย่อ/ปีเดียวกัน) ตรวจแล้วเปลี่ยนได้
                                · <strong>โครงการที่เลือกจะใช้กับทั้งเครื่องที่อัปเดตและเครื่องใหม่</strong></p>
                        </div>
                        <div class="row no-gutters">
                            @foreach ([
                                ['2. ยี่ห้อ', 'brands', $brandMap, $plan['brand_files'], $brands->map(fn ($b) => ['id' => $b->id, 'name' => $b->brand_name]), 'สร้างยี่ห้อใหม่ชื่อนี้'],
                                ['3. โครงการ', 'projects', $projectMap, $plan['project_files'], $projects->map(fn ($p) => ['id' => $p->id, 'name' => $p->project_name]), 'สร้างโครงการใหม่ชื่อนี้'],
                            ] as [$title, $field, $map, $files, $options, $newLabel])
                                <div class="col-lg-6">
                                    <div class="table-responsive" style="max-height:420px">
                                        <table class="table table-sm table-head-fixed mb-0" data-map="{{ $field }}">
                                            <thead><tr><th>{{ $title }}ในไฟล์</th><th class="text-right">แถว</th><th style="min-width:260px">ใช้ในระบบเป็น</th></tr></thead>
                                            <tbody>
                                                @forelse (array_keys($map) as $i => $key)
                                                    @php($name = $files[$key]['name'] ?? $key)
                                                    <tr>
                                                        <td>{{ $name }}</td>
                                                        <td class="text-right">{{ number_format($files[$key]['rows'] ?? 0) }}</td>
                                                        <td>
                                                            <select name="{{ $field }}[{{ $i }}]" class="form-control form-control-sm" aria-label="ใช้ในระบบเป็น สำหรับ {{ $name }}">
                                                                <option value="new" @selected($map[$key] === 'new')>+ {{ $newLabel }}</option>
                                                                @foreach (array_keys($map) as $other)
                                                                    @continue($other === $key)
                                                                    <option value="as:{{ $other }}" @selected($map[$key] === 'as:' . $other)>รวมกับชื่อใหม่: {{ $files[$other]['name'] ?? $other }}</option>
                                                                @endforeach
                                                                <optgroup label="มีอยู่แล้วในระบบ">
                                                                    @foreach ($options as $o)
                                                                        <option value="id:{{ $o['id'] }}" @selected($map[$key] === 'id:' . $o['id'])>{{ $o['name'] }}</option>
                                                                    @endforeach
                                                                </optgroup>
                                                            </select>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr><td colspan="3" class="text-muted">ทุกชื่อตรงกับในระบบ</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-outline-primary btn-sm">บันทึกการจับคู่ยี่ห้อและโครงการ แล้วคำนวณใหม่</button>
                            @if ($plan['new_projects'])
                                <small class="text-muted ml-2">จะสร้างโครงการใหม่: {{ implode(' · ', $plan['new_projects']) }}</small>
                            @endif
                        </div>
                    </form>
                </div>

                @if ($plan['warnings'])
                    <div class="card">
                        <div class="card-header"><h3 class="card-title">4. ค่าที่ระบบไม่นำเข้า (ช่องนั้นจะว่าง แถวยังนำเข้าได้)</h3></div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>เรื่อง</th><th class="text-right">จำนวน</th><th>แถวใน Excel (สูงสุด 15)</th></tr></thead>
                                <tbody>
                                    @foreach ($plan['warnings'] as $label => $w)
                                        <tr><td>{{ $label }}</td><td class="text-right">{{ number_format($w['count']) }}</td><td>{{ implode(', ', $w['rows']) }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <div class="card">
                    <div class="card-header"><h3 class="card-title">5. แถวที่ข้าม ({{ count($plan['skip']) }})</h3></div>
                    <div class="card-body table-responsive p-0" style="max-height:320px">
                        <table class="table table-sm table-head-fixed mb-0">
                            <thead><tr><th>แถว</th><th>ชื่อเครื่อง</th><th>เหตุผล</th></tr></thead>
                            <tbody>
                                @forelse ($plan['skip'] as $s)
                                    <tr><td>{{ $s['row'] }}</td><td>{{ $s['name'] }}</td><td>{{ $s['reason'] }}</td></tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted">ไม่มี</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title">6. ตัวอย่างรายการที่จะอัปเดต (50 แถวแรก)</h3></div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>แถว</th><th>ชื่อเครื่อง</th><th>รายการเดิม</th><th>จับคู่ด้วย</th></tr></thead>
                            <tbody>
                                @forelse (array_slice($plan['update'], 0, 50) as $u)
                                    <tr><td>{{ $u['row'] }}</td><td>{{ $u['fields']['inv_name'] ?? '' }}</td><td>#{{ $u['id'] }}</td><td>{{ $u['by'] }}</td></tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted">ไม่มี</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="imp-sticky d-flex flex-wrap align-items-center justify-content-between">
                    <div class="mr-3 my-1">
                        <strong>พร้อมนำเข้า:</strong> อัปเดต {{ number_format(count($plan['update'])) }} · เพิ่มใหม่ {{ number_format(count($plan['create'])) }}
                        · ข้าม {{ number_format(count($plan['skip'])) }}
                        <div class="small text-muted">แนะนำให้สำรองฐานข้อมูลก่อน · ระบบคำนวณใหม่อีกครั้งตอนกดยืนยัน</div>
                    </div>
                    <form action="{{ route('inventory_import.apply', $token) }}" method="POST" id="impApply" class="my-1" data-apply="{{ route('inventory_import.apply', $token) }}"
                          data-update="{{ count($plan['update']) }}" data-create="{{ count($plan['create']) }}" data-skip="{{ count($plan['skip']) }}">
                        @csrf
                        <a href="{{ route('inventory_import.index') }}" class="btn btn-default mr-2">ยกเลิก</a>
                        {{-- ทดลองกับฐานข้อมูลจริงแล้วยกเลิก — ใช้ตรวจก่อนนำเข้าจริง --}}
                        <button type="submit" class="btn btn-outline-primary mr-2" id="impCheck" formaction="{{ route('inventory_import.check', $token) }}" formnovalidate
                                @disabled(!$plan['update'] && !$plan['create'])>
                            <i class="fas fa-vial mr-1"></i> ทดลองนำเข้า (ไม่บันทึก)
                        </button>
                        <button type="submit" class="btn btn-primary" id="impSubmit" @disabled(!$plan['update'] && !$plan['create'])>
                            <i class="fas fa-file-import mr-1"></i> ยืนยันนำเข้า
                        </button>
                    </form>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('scripts')
{{-- 2.9.3: กล่องยืนยันแบบ SweetAlert แทน confirm() ของเบราว์เซอร์ --}}
<script src="{{ asset('vendor/sweetalert/sweetalert.all.js') }}"></script>
<script>
(function () {
    var f = document.getElementById('impApply');
    if (!f) return;
    // 2.15.14: กด Back กลับมาหน้านี้ (หน้าเก่าจาก cache) ปุ่มต้องไม่ค้างสถานะ "กำลังนำเข้า…"
    ['impSubmit', 'impCheck'].forEach(function (id) {
        var b = document.getElementById(id);
        if (b) { b.dataset.label = b.innerHTML; b.dataset.off = b.disabled ? '1' : ''; }
    });
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        ['impSubmit', 'impCheck'].forEach(function (id) {
            var b = document.getElementById(id);
            if (b && b.dataset.label) { b.innerHTML = b.dataset.label; b.disabled = b.dataset.off === '1'; }
        });
        var h = f.querySelector('input[name=_check]'); if (h) h.remove();
        f.action = f.dataset.apply;
    });
    var n = function (k) { return Number(f.dataset[k] || 0).toLocaleString('th-TH'); };
    var go = function () {
        var b = document.getElementById('impSubmit');
        b.disabled = true;
        b.innerHTML = '<span class="spinner-border mr-1" role="status" aria-hidden="true"></span> กำลังนำเข้า…';
        f.submit();
    };
    f.addEventListener('submit', function (e) {
        // ปุ่มทดลองนำเข้า: ส่งไปหน้า check เลย ไม่ต้องยืนยัน
        if (e.submitter && e.submitter.id === 'impCheck') {
            e.submitter.disabled = true;
            e.submitter.innerHTML = '<span class="spinner-border mr-1" role="status" aria-hidden="true"></span> กำลังทดลอง…';
            var h = document.createElement('input'); h.type = 'hidden'; h.name = '_check'; h.value = '1'; f.appendChild(h);
            f.action = e.submitter.getAttribute('formaction');
            return;
        }
        e.preventDefault();
        if (typeof Swal === 'undefined') { if (confirm('ยืนยันนำเข้า: อัปเดต ' + n('update') + ' · เพิ่มใหม่ ' + n('create') + ' รายการ?')) go(); return; }
        Swal.fire({
            title: 'ยืนยันนำเข้าไฟล์?',
            html:
                '<div class="imp-swal">' +
                  '<div class="imp-swal-box is-update"><i class="fas fa-sync-alt"></i><b>' + n('update') + '</b><span>อัปเดตเครื่องเดิม</span></div>' +
                  '<div class="imp-swal-box is-create"><i class="fas fa-plus-circle"></i><b>' + n('create') + '</b><span>เพิ่มเครื่องใหม่</span></div>' +
                  '<div class="imp-swal-box is-skip"><i class="fas fa-forward"></i><b>' + n('skip') + '</b><span>แถวที่ข้าม</span></div>' +
                '</div>' +
                '<p class="imp-swal-note"><i class="fas fa-shield-alt"></i> ระบบไม่ลบเครื่องที่ไม่มีในไฟล์ · ช่องว่างในไฟล์ไม่ล้างข้อมูลเดิม<br>ควรสำรองฐานข้อมูลก่อนนำเข้าทุกครั้ง</p>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-file-import mr-1"></i> นำเข้าเลย',
            cancelButtonText: 'ยกเลิก',
            reverseButtons: true,
            focusCancel: true,
            confirmButtonColor: '#0c7187',
            cancelButtonColor: '#94a3b8',
            width: 560,
        }).then(function (r) { if (r.isConfirmed) go(); });
    });
})();
</script>
<style>
.imp-swal { display: flex; gap: .6rem; justify-content: center; flex-wrap: wrap; margin: .25rem 0 .9rem; }
.imp-swal-box { flex: 1 1 120px; border-radius: 12px; padding: .75rem .5rem; display: flex; flex-direction: column; align-items: center; gap: .15rem; }
.imp-swal-box i { font-size: 1.1rem; opacity: .8; }
.imp-swal-box b { font-size: 1.6rem; line-height: 1.2; }
.imp-swal-box span { font-size: .85rem; }
.imp-swal-box.is-update { background: #e6f4f6; color: #0c5566; }
.imp-swal-box.is-create { background: #e7f8f3; color: #0f766e; }
.imp-swal-box.is-skip { background: #f1f5f9; color: #475569; }
.imp-swal-note { font-size: .85rem; color: #64748b; margin: 0; }
</style>
@endsection
