@extends('layouts.adminlte')

@section('title', 'ตรวจข้อมูลซ้ำ')

@php

    $verdictMeta = [
        \App\Support\InventoryDuplicates::SAME => ['tone' => 'danger', 'icon' => 'copy', 'todo' => 'เก็บรายการที่ข้อมูลครบกว่าไว้ แล้วลบรายการที่เหลือ'],
        \App\Support\InventoryDuplicates::CHECK => ['tone' => 'warning', 'icon' => 'search', 'todo' => 'ให้หน่วยดู Serial / MAC ที่ตัวเครื่องจริง แล้วแก้ค่าที่ผิด หรือลบถ้าซ้ำจริง'],
        \App\Support\InventoryDuplicates::DIFF => ['tone' => 'success', 'icon' => 'pen', 'todo' => 'เป็นคนละเครื่อง ไม่ต้องลบ — แก้ Serial / MAC ที่กรอกผิดให้ตรงกับเครื่องจริง'],
    ];
    $unitOf = fn ($m) => trim(collect([$m->gong, $m->panag])->filter()->implode(' / '));
    $statusOf = fn ($m) => $m->inv_status === null || $m->inv_status === '' ? '' : ((int) $m->inv_status === 1 ? 'ใช้งาน' : 'ไม่ใช้งาน');
@endphp

@section('style')
    <style>
        .mf-dup-tabs { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: .75rem; }
        .mf-dup-tabs .btn { border-radius: 999px; }
        .mf-dup-tools { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; margin-bottom: 1rem; }
        .mf-dup-tools .form-control { max-width: 340px; flex: 1 1 220px; }
        .mf-dup-group { border: 1px solid var(--mf-border, #e6ebf1); border-left-width: 4px; border-radius: .75rem; margin-bottom: .6rem; background: #fff; box-shadow: var(--mf-shadow, none); }
        .mf-dup-group.is-same { border-left-color: var(--mf-danger, #d64545); }
        .mf-dup-group.is-check { border-left-color: #e0a100; }
        .mf-dup-group.is-diff { border-left-color: var(--mf-success, #178a5a); }
        .mf-dup-sum { list-style: none; display: flex; align-items: center; gap: .75rem; padding: .7rem 1rem; cursor: pointer; }
        .mf-dup-sum::-webkit-details-marker { display: none; }
        .mf-dup-sum .main { flex: 1; min-width: 0; }
        .mf-dup-sum .names { font-weight: 600; color: var(--mf-text, #0f172a); overflow-wrap: anywhere; }
        .mf-dup-sum .meta { font-size: .82rem; color: var(--mf-text-muted, #64748b); margin-top: .1rem; }
        .mf-dup-sum .gno { font-size: .78rem; color: var(--mf-text-muted, #64748b); white-space: nowrap; }
        .mf-dup-sum .count { white-space: nowrap; font-size: .85rem; color: var(--mf-text-2, #475569); }
        .mf-dup-sum .chev { transition: transform .15s; color: var(--mf-text-muted, #64748b); }
        .mf-dup-group[open] > .mf-dup-sum { border-bottom: 1px solid var(--mf-border, #e6ebf1); }
        .mf-dup-group[open] > .mf-dup-sum .chev { transform: rotate(180deg); }
        .mf-dup-badge { display: inline-block; padding: .15rem .6rem; border-radius: 999px; font-size: .78rem; font-weight: 600; white-space: nowrap; }
        .mf-dup-badge.is-same { background: var(--mf-danger-100, #fdecec); color: #a52a2a; }
        .mf-dup-badge.is-check { background: var(--mf-warning-100, #fef3e2); color: var(--mf-warning, #b45309); }
        .mf-dup-badge.is-diff { background: var(--mf-success-100, #e7f6ef); color: var(--mf-success, #178a5a); }
        .mf-dup-body { padding: .75rem 1rem 1rem; }
        .mf-dup-why { display: flex; gap: .6rem; align-items: flex-start; padding: .6rem .8rem; border-radius: .6rem; background: var(--mf-surface-2, #fafbfc); border: 1px solid var(--mf-border-2, #eef2f6); margin-bottom: .75rem; font-size: .9rem; }
        .mf-dup-why i { margin-top: .2rem; color: var(--mf-primary, #0c7187); }
        .mf-dup-why .todo { color: var(--mf-text-muted, #64748b); }
        .mf-cmp-wrap { overflow-x: auto; border: 1px solid var(--mf-border, #e6ebf1); border-radius: .6rem; }
        .mf-cmp { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .88rem; }
        .mf-cmp th, .mf-cmp td { padding: .4rem .7rem; border-bottom: 1px solid var(--mf-border-2, #eef2f6); vertical-align: top; }
        .mf-cmp tr:last-child > * { border-bottom: 0; }
        .mf-cmp thead th { background: var(--mf-primary-50, #f2f9fb); font-weight: 600; min-width: 190px; }
        .mf-cmp thead th .id { font-size: .78rem; color: var(--mf-text-muted, #64748b); font-weight: 400; }
        .mf-cmp .lbl { position: sticky; left: 0; z-index: 1; background: #fff; color: var(--mf-text-2, #475569); white-space: nowrap; font-weight: 500; min-width: 150px; width: 150px; }
        .mf-cmp thead .lbl { background: var(--mf-primary-50, #f2f9fb); }
        .mf-cmp .sep td, .mf-cmp .sep th { border-top: 2px solid var(--mf-border, #e6ebf1); }
        .mf-cmp .mono { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: .82rem; word-break: break-all; }
        .mf-cmp .hit { background: #fff1c2; border-radius: .25rem; padding: 0 .25rem; font-weight: 600; }
        .mf-cmp tr.is-diff td { background: #fff7f7; }
        .mf-cmp tr.is-diff .lbl::after { content: 'ต่างกัน'; margin-left: .4rem; font-size: .7rem; padding: 0 .35rem; border-radius: 999px; background: var(--mf-danger-100, #fdecec); color: #a52a2a; }
        .mf-cmp .empty { color: #b6c0cc; }
        .mf-cmp tr.is-same-spec td { background: #f6fbf8; }
        .mf-cmp .spec-chip { display: inline-block; margin: .1rem .35rem .1rem 0; padding: .1rem .5rem; border-radius: 999px; background: #fff; border: 1px solid var(--mf-border, #e6ebf1); font-size: .82rem; }
        .mf-cmp .spec-chip .k { color: var(--mf-text-muted, #64748b); }
        .mf-cmp .acts { white-space: nowrap; }
        .mf-cmp .acts .btn { margin: 0 .25rem .25rem 0; }
        .mf-dup-none { display: none; }
        @media (max-width: 575.98px) {
            .mf-dup-sum { padding: .6rem .75rem; gap: .35rem .5rem; flex-wrap: wrap; }
            .mf-dup-sum .count { display: none; }
            .mf-dup-sum .gno { order: 1; margin-left: auto; }
            .mf-dup-sum .chev { order: 2; }
            .mf-dup-sum .main { order: 3; flex-basis: 100%; }
            .mf-cmp .lbl { min-width: 110px; width: 110px; white-space: normal; }
            .mf-cmp thead th { min-width: 160px; }
        }
    </style>
@endsection

@section('content')
    <div class="content-wrapper">
        <x-page-hero icon="clone" :compact="true" subtitle="เครื่องที่ Serial หรือ MAC ตรงกัน แยกตามผลการตรวจ — กดที่กลุ่มเพื่อเทียบข้อมูลทีละเครื่อง แล้วแก้หรือลบรายการที่ผิด">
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
                    <x-stat label="กลุ่มทั้งหมด" :value="$stats['groups']" :sub="number_format($stats['machines']) . ' เครื่อง'" icon="clone" tone="primary"
                            :href="route('inventory_duplicates.index', [], false)" link="ดูทั้งหมด" />
                    <x-stat :label="\App\Support\InventoryDuplicates::VERDICTS[\App\Support\InventoryDuplicates::SAME]" :value="$stats[\App\Support\InventoryDuplicates::SAME]" :sub="number_format($stats[\App\Support\InventoryDuplicates::SAME . '_machines']) . ' เครื่อง · ลบรายการซ้ำได้'" icon="copy" tone="warning"
                            :href="route('inventory_duplicates.index', ['v' => \App\Support\InventoryDuplicates::SAME], false)" link="ดูกลุ่มนี้" />
                    <x-stat :label="\App\Support\InventoryDuplicates::VERDICTS[\App\Support\InventoryDuplicates::CHECK]" :value="$stats[\App\Support\InventoryDuplicates::CHECK]" :sub="number_format($stats[\App\Support\InventoryDuplicates::CHECK . '_machines']) . ' เครื่อง · ให้หน่วยเช็ก'" icon="search" tone="info"
                            :href="route('inventory_duplicates.index', ['v' => \App\Support\InventoryDuplicates::CHECK], false)" link="ดูกลุ่มนี้" />
                    <x-stat :label="\App\Support\InventoryDuplicates::VERDICTS[\App\Support\InventoryDuplicates::DIFF]" :value="$stats[\App\Support\InventoryDuplicates::DIFF]" :sub="number_format($stats[\App\Support\InventoryDuplicates::DIFF . '_machines']) . ' เครื่อง · แก้ค่าที่กรอกผิด'" icon="pen" tone="success"
                            :href="route('inventory_duplicates.index', ['v' => \App\Support\InventoryDuplicates::DIFF], false)" link="ดูกลุ่มนี้" />
                </div>

                <div class="mf-dup-tabs" role="group" aria-label="กรองตามผลการตรวจ">
                    <a href="{{ route('inventory_duplicates.index', [], false) }}" class="btn btn-sm {{ $v ? 'btn-outline-primary' : 'btn-primary' }}">ทั้งหมด ({{ $stats['groups'] }})</a>
                    @foreach (\App\Support\InventoryDuplicates::VERDICTS as $key => $label)
                        <a href="{{ route('inventory_duplicates.index', ['v' => $key], false) }}" class="btn btn-sm {{ $v === $key ? 'btn-primary' : 'btn-outline-primary' }}">{{ $label }} ({{ $stats[$key] }})</a>
                    @endforeach
                </div>

                @if ($groups)
                    <div class="mf-dup-tools">
                        <input type="search" id="dupSearch" class="form-control form-control-sm" placeholder="ค้นชื่อเครื่อง, Serial, MAC, หน่วย…" aria-label="ค้นในกลุ่มที่ซ้ำ">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-dup-toggle="open"><i class="fas fa-expand-alt mr-1"></i>ขยายทั้งหมด</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-dup-toggle="close"><i class="fas fa-compress-alt mr-1"></i>ย่อทั้งหมด</button>
                        <span class="small text-muted ml-auto" id="dupShown">{{ count($groups) }} กลุ่ม</span>
                    </div>
                @endif

                @forelse ($groups as $gi => $g)
                    @php
                        $hit = collect($g['shared'])->groupBy(0)->map(fn ($x) => $x->pluck(1)->all());
                        $members = $g['members'];
                        $meta = $verdictMeta[$g['verdict']];
                        $units = collect($members)->map($unitOf)->filter()->unique()->implode(' · ');
                        $kinds = collect($g['shared'])->pluck(0)->unique()->implode(' + ');
                        // สเปกที่เหมือนกันทุกเครื่องรวมเป็นบรรทัดเดียว เหลือแถวเฉพาะช่องที่ต่างกัน/ไม่ครบ → อ่านสั้นลงและเห็นจุดต่างทันที
                        $specRows = [];
                        $sameSpecs = [];
                        foreach (\App\Support\InventoryDuplicates::SPEC_FIELDS as $f => $label) {
                            $vals = array_map(fn ($m) => \App\Support\InventoryDuplicates::specValue($m, $f), $members);
                            $filled = collect($vals)->reject(fn ($x) => $x === '' || $x === '-');
                            if ($filled->isEmpty()) {
                                continue;
                            }
                            $keys = collect($members)->map(fn ($m) => \App\Support\InventoryDuplicates::specKey($m, $f))->unique();
                            if ($filled->count() === count($members) && $keys->count() === 1) {
                                $sameSpecs[] = [$label, $vals[0]];
                            } else {
                                $specRows[] = [$label, $vals, in_array($f, $g['diffFields'], true)];
                            }
                        }
                    @endphp
                    <details class="mf-dup-group is-{{ $g['verdict'] }}" data-dup-group="{{ $gi + 1 }}" @if ($gi === 0 && count($groups) <= 3) open @endif>
                        <summary class="mf-dup-sum">
                            <span class="mf-dup-badge is-{{ $g['verdict'] }}">{{ \App\Support\InventoryDuplicates::VERDICTS[$g['verdict']] }}</span>
                            <span class="main">
                                <span class="names">{{ collect($members)->map(fn ($m) => $m->inv_name ?: '#' . $m->id)->implode(' · ') }}</span>
                                <span class="meta d-block">ตรงกันที่ {{ $kinds }}@if ($units) · {{ $units }}@endif</span>
                            </span>
                            <span class="count">{{ count($members) }} เครื่อง</span>
                            <span class="gno">กลุ่ม {{ $gi + 1 }}</span>
                            <i class="fas fa-chevron-down chev" aria-hidden="true"></i>
                        </summary>

                        <div class="mf-dup-body">
                            <div class="mf-dup-why">
                                <i class="fas fa-{{ $meta['icon'] }}" aria-hidden="true"></i>
                                <div><strong>{{ $g['reason'] }}</strong><div class="todo">ควรทำ: {{ $meta['todo'] }}</div></div>
                            </div>

                            <div class="mf-cmp-wrap">
                                <table class="mf-cmp">
                                    <thead>
                                        <tr>
                                            <th class="lbl" scope="col">ข้อมูล</th>
                                            @foreach ($members as $m)
                                                <th scope="col" data-dup-id="{{ $m->id }}">{{ $m->inv_name ?: '-' }}<div class="id">#{{ $m->id }}</div></th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <th class="lbl" scope="row">หน่วย</th>
                                            @foreach ($members as $m)<td>{!! e($unitOf($m)) ?: '<span class="empty">-</span>' !!}</td>@endforeach
                                        </tr>
                                        <tr>
                                            <th class="lbl" scope="row">Serial</th>
                                            @foreach ($members as $m)
                                                @php($serialHit = in_array(\App\Support\InventoryDuplicates::serialKey($m->inv_serial_number), $hit['Serial'] ?? [], true))
                                                <td class="mono">@if ($m->inv_serial_number)<span class="{{ $serialHit ? 'hit' : '' }}">{{ $m->inv_serial_number }}</span>@else<span class="empty">-</span>@endif</td>
                                            @endforeach
                                        </tr>
                                        <tr>
                                            <th class="lbl" scope="row">MAC</th>
                                            @foreach ($members as $m)
                                                @php($macHit = (bool) array_intersect(\App\Support\InventoryDuplicates::macs($m->inv_mac_address), $hit['MAC'] ?? []))
                                                <td class="mono">@if ($m->inv_mac_address)<span class="{{ $macHit ? 'hit' : '' }}">{{ $m->inv_mac_address }}</span>@else<span class="empty">-</span>@endif</td>
                                            @endforeach
                                        </tr>
                                        @foreach ($specRows as $i => [$label, $vals, $isDiff])
                                            <tr class="{{ $isDiff ? 'is-diff' : '' }}{{ $i === 0 ? ' sep' : '' }}">
                                                <th class="lbl" scope="row">{{ $label }}</th>
                                                @foreach ($vals as $val)<td>{!! $val !== '' ? e($val) : '<span class="empty">-</span>' !!}</td>@endforeach
                                            </tr>
                                        @endforeach
                                        @if ($sameSpecs)
                                            <tr class="is-same-spec{{ $specRows ? '' : ' sep' }}">
                                                <th class="lbl" scope="row">สเปกที่ตรงกัน</th>
                                                <td colspan="{{ count($members) }}">
                                                    @foreach ($sameSpecs as [$label, $val])
                                                        <span class="spec-chip"><span class="k">{{ $label }}</span> {{ $val }}</span>
                                                    @endforeach
                                                </td>
                                            </tr>
                                        @endif
                                        <tr class="sep">
                                            <th class="lbl" scope="row">เลขครุภัณฑ์</th>
                                            @foreach ($members as $m)<td class="mono">{!! $m->inv_rtaf_serial ? e($m->inv_rtaf_serial) : '<span class="empty">-</span>' !!}</td>@endforeach
                                        </tr>
                                        <tr>
                                            <th class="lbl" scope="row">สถานะ / บันทึกเมื่อ</th>
                                            @foreach ($members as $m)
                                                <td>{{ $statusOf($m) ?: '-' }} <span class="text-muted small">· {{ $m->created_at ? thaiDateBE($m->created_at) : '-' }}</span></td>
                                            @endforeach
                                        </tr>
                                        <tr class="sep">
                                            <th class="lbl" scope="row">จัดการ</th>
                                            @foreach ($members as $m)
                                                <td class="acts">
                                                    <a href="{{ route('inventorys.show', $m->id, false) }}" class="btn btn-xs btn-outline-secondary" aria-label="ดูเครื่อง #{{ $m->id }}">ดู</a>
                                                    <a href="{{ route('inventorys.edit', $m->id, false) }}" class="btn btn-xs btn-outline-primary" aria-label="แก้ไขเครื่อง #{{ $m->id }}">แก้ไข</a>
                                                    <form action="{{ route('inventorys.destroy', $m->id, false) }}" method="POST" class="d-inline" data-dup-delete="{{ $m->inv_name ?: '#' . $m->id }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="back" value="duplicates">
                                                        <button type="submit" class="btn btn-xs btn-outline-danger" aria-label="ลบเครื่อง #{{ $m->id }}">ลบ</button>
                                                    </form>
                                                </td>
                                            @endforeach
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </details>
                @empty
                    <div class="card"><div class="card-body text-center text-muted py-5">
                        <i class="fas fa-check-circle fa-2x text-success mb-2 d-block"></i>ไม่พบสินทรัพย์ที่ Serial / MAC ตรงกัน{{ $v ? ' ในหมวดนี้' : '' }}
                    </div></div>
                @endforelse

                <div class="card mf-dup-none" id="dupNone"><div class="card-body text-center text-muted py-4">ไม่พบกลุ่มที่ตรงกับคำค้น</div></div>

                <p class="text-muted small mt-3 mb-0"><i class="fas fa-info-circle mr-1"></i>
                    ช่องสีเหลือง = ค่าที่ตรงกันในกลุ่ม · แถวสีชมพู = สเปกที่ต่างกัน · แถวสีเขียว = สเปกที่ทุกเครื่องเหมือนกัน · เลขครุภัณฑ์ไม่ใช้จับกลุ่ม เพราะเป็นเลขชุดจัดซื้อที่หลายเครื่องใช้ร่วมกัน
                    · ผลการตรวจเป็นการคาดจากข้อมูล ควรยืนยันที่ตัวเครื่องก่อนลบ · กลุ่มจะหายไปเองเมื่อไม่มีค่าตรงกันแล้ว</p>
            </div>
        </section>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            var groups = Array.prototype.slice.call(document.querySelectorAll('.mf-dup-group'));
            var search = document.getElementById('dupSearch');
            var shown = document.getElementById('dupShown');
            var none = document.getElementById('dupNone');

            document.querySelectorAll('[data-dup-toggle]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var open = b.getAttribute('data-dup-toggle') === 'open';
                    groups.forEach(function (g) { if (g.style.display !== 'none') g.open = open; });
                });
            });

            if (search) {
                search.addEventListener('input', function () {
                    var q = search.value.trim().toLowerCase();
                    var n = 0;
                    groups.forEach(function (g) {
                        var ok = !q || g.textContent.toLowerCase().indexOf(q) !== -1;
                        g.style.display = ok ? '' : 'none';
                        if (ok) n++;
                    });
                    shown.textContent = n + ' กลุ่ม';
                    none.style.display = n ? 'none' : 'block';
                });
            }
        })();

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
