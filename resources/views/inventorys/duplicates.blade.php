@extends('layouts.adminlte')

@section('title', 'ตรวจข้อมูลซ้ำ')

@section('style')
    <style>
        .mf-dup-group { border: 1px solid var(--mf-border, #e3e8ee); border-radius: .75rem; margin-bottom: 1rem; overflow: hidden; background: #fff; }
        .mf-dup-head { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem .75rem; padding: .6rem 1rem; background: #f7f9fb; border-bottom: 1px solid var(--mf-border, #e3e8ee); }
        .mf-dup-head .num { font-weight: 700; }
        .mf-dup-key { display: inline-block; padding: .1rem .5rem; border-radius: 999px; background: #fff4d6; color: #5c3d00; font-size: .8rem; font-family: ui-monospace, Menlo, Consolas, monospace; }
        .mf-dup-table td, .mf-dup-table th { vertical-align: middle; font-size: .9rem; }
        .mf-dup-table .hit { background: #fff4d6; border-radius: .25rem; padding: 0 .2rem; }
        .mf-dup-table .mono { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: .82rem; word-break: break-all; }
        .mf-dup-actions { white-space: nowrap; }
        .mf-dup-filter .btn { margin: 0 .25rem .5rem 0; }
    </style>
@endsection

@section('content')
    <div class="content-wrapper">
        <x-page-hero icon="clone" :compact="true" subtitle="เครื่องที่ Serial / MAC / เลขครุภัณฑ์ ตรงกัน — ตรวจทีละกลุ่มว่าเป็นเครื่องเดียวกันจริงหรือกรอกผิด แล้วแก้หรือลบเครื่องที่ซ้ำ">
            <x-slot:title>ตรวจข้อมูลซ้ำ</x-slot:title>
            <x-slot:crumbs>
                <li class="breadcrumb-item"><a href="/dashboard">หน้าหลัก</a></li>
                <li class="breadcrumb-item"><a href="/inventorys_index">รายการบัญชีสินทรัพย์</a></li>
                <li class="breadcrumb-item active">ตรวจข้อมูลซ้ำ</li>
            </x-slot:crumbs>
        </x-page-hero>

        <section class="content">
            <div class="container-fluid">
                <div class="row mf-kpi-row">
                    <x-stat label="กลุ่มที่ต้องตรวจ" :value="$stats['groups']" :sub="number_format($stats['machines']) . ' เครื่อง'" icon="clone" :tone="$stats['groups'] ? 'warning' : 'success'" />
                    <x-stat label="Serial ตรงกัน" :value="$stats['Serial']" sub="กลุ่ม" icon="barcode" tone="info" />
                    <x-stat label="MAC ตรงกัน" :value="$stats['MAC']" sub="กลุ่ม (ไม่นับ MAC กลางของอะแดปเตอร์เสมือน)" icon="network-wired" tone="info" />
                    <x-stat label="เลขครุภัณฑ์ตรงกัน" :value="$stats['เลขครุภัณฑ์']" sub="กลุ่ม" icon="hashtag" tone="info" />
                </div>

                <div class="mf-dup-filter" role="group" aria-label="กรองตามสิ่งที่ตรงกัน">
                    <a href="{{ route('inventory_duplicates.index', [], false) }}" class="btn btn-sm {{ $by ? 'btn-outline-primary' : 'btn-primary' }}">ทั้งหมด ({{ $stats['groups'] }})</a>
                    @foreach (\App\Http\Controllers\InventoryDuplicateController::KINDS as $k)
                        <a href="{{ route('inventory_duplicates.index', ['by' => $k], false) }}" class="btn btn-sm {{ $by === $k ? 'btn-primary' : 'btn-outline-primary' }}">{{ $k }} ({{ $stats[$k] }})</a>
                    @endforeach
                </div>

                <p class="text-muted small"><i class="fas fa-info-circle mr-1"></i>
                    ช่องสีเหลือง = ค่าที่ตรงกันในกลุ่ม · ถ้าเป็นคนละเครื่อง (เช่น คัดลอก MAC ผิดตอนสำรวจ) ให้กด <strong>แก้ไข</strong> แล้วแก้ค่าที่ผิด
                    · ถ้าเป็นเครื่องเดียวกันบันทึกซ้ำ ให้เก็บรายการที่ข้อมูลครบกว่าแล้ว <strong>ลบ</strong> อีกรายการ · กลุ่มจะหายไปเองเมื่อไม่มีค่าตรงกันแล้ว</p>

                @forelse ($groups as $gi => $g)
                    @php($hit = collect($g['shared'])->groupBy(0)->map(fn ($v) => $v->pluck(1)->all()))
                    <div class="mf-dup-group" data-dup-group="{{ $gi + 1 }}">
                        <div class="mf-dup-head">
                            <span class="num">กลุ่มที่ {{ $gi + 1 }}</span>
                            <span class="text-muted">{{ count($g['members']) }} เครื่อง · ตรงกันที่</span>
                            @foreach ($g['shared'] as [$kind, $value])
                                <span class="mf-dup-key" title="{{ $kind }}">{{ $kind }}: {{ $value }}</span>
                            @endforeach
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0 mf-dup-table">
                                <thead><tr><th>#</th><th>ชื่อเครื่อง</th><th>ประเภท</th><th>หน่วย</th><th>Serial</th><th>MAC</th><th>เลขครุภัณฑ์</th><th>บันทึกเมื่อ</th><th class="text-right">จัดการ</th></tr></thead>
                                <tbody>
                                    @foreach ($g['members'] as $m)
                                        @php($serialHit = in_array(\App\Support\InventoryDuplicates::serialKey($m->inv_serial_number), $hit['Serial'] ?? [], true))
                                        @php($macHit = (bool) array_intersect(\App\Support\InventoryDuplicates::macs($m->inv_mac_address), $hit['MAC'] ?? []))
                                        @php($rtafHit = in_array(\App\Support\InventoryDuplicates::rtafKey($m->inv_rtaf_serial), $hit['เลขครุภัณฑ์'] ?? [], true))
                                        <tr data-dup-id="{{ $m->id }}">
                                            <td>{{ $m->id }}</td>
                                            <td>{{ $m->inv_name ?: '-' }}</td>
                                            <td>{{ $m->type_label }}</td>
                                            <td>{{ trim(collect([$m->gong, $m->panag])->filter()->implode(' / ')) ?: '-' }}</td>
                                            <td class="mono"><span class="{{ $serialHit ? 'hit' : '' }}">{{ $m->inv_serial_number ?: '-' }}</span></td>
                                            <td class="mono"><span class="{{ $macHit ? 'hit' : '' }}">{{ $m->inv_mac_address ?: '-' }}</span></td>
                                            <td class="mono"><span class="{{ $rtafHit ? 'hit' : '' }}">{{ $m->inv_rtaf_serial ?: '-' }}</span></td>
                                            <td class="small text-muted">{{ $m->created_at ? thaiDateBE($m->created_at) : '-' }}</td>
                                            <td class="mf-dup-actions text-right">
                                                <a href="{{ route('inventorys.show', $m->id, false) }}" class="btn btn-xs btn-outline-secondary" aria-label="ดูเครื่อง #{{ $m->id }}">ดู</a>
                                                <a href="{{ route('inventorys.edit', $m->id, false) }}" class="btn btn-xs btn-outline-primary" aria-label="แก้ไขเครื่อง #{{ $m->id }}">แก้ไข</a>
                                                <form action="{{ route('inventorys.destroy', $m->id, false) }}" method="POST" class="d-inline" data-dup-delete="{{ $m->inv_name ?: '#' . $m->id }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="back" value="duplicates">
                                                    <button type="submit" class="btn btn-xs btn-outline-danger" aria-label="ลบเครื่อง #{{ $m->id }}">ลบ</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="card"><div class="card-body text-center text-muted py-5">
                        <i class="fas fa-check-circle fa-2x text-success mb-2 d-block"></i>ไม่พบสินทรัพย์ที่ Serial / MAC / เลขครุภัณฑ์ ตรงกัน
                    </div></div>
                @endforelse
            </div>
        </section>
    </div>
@endsection

@section('scripts')
    <script>
        // ยืนยันก่อนลบ (ใช้ SweetAlert ของ layout)
        document.addEventListener('submit', function (e) {
            var f = e.target;
            if (!f.matches('[data-dup-delete]') || f.dataset.confirmed) return;
            e.preventDefault();
            var name = f.getAttribute('data-dup-delete');
            mfWithSwal(function () {
                if (!window.Swal) { if (window.confirm('ลบ ' + name + ' ?')) { f.dataset.confirmed = '1'; f.submit(); } return; }
                Swal.fire({
                    icon: 'warning', title: 'ลบสินทรัพย์นี้?', text: name + ' — ประวัติซ่อมและผู้ใช้เครื่องของรายการนี้จะถูกลบด้วย',
                    showCancelButton: true, confirmButtonText: 'ลบ', cancelButtonText: 'ยกเลิก', reverseButtons: true, focusCancel: true,
                    customClass: { confirmButton: 'mf-swal-danger' }
                }).then(function (r) { if (r.isConfirmed) { f.dataset.confirmed = '1'; f.submit(); } });
            });
        });
    </script>
@endsection
