@extends('layouts.adminlte')

@section('title', 'ตัวอย่างการนำเข้าไฟล์สำรวจ')

@section('content')
    @php
        $depLabel = fn ($d) => trim(collect([$d->gong, $d->fay, $d->panag])->filter()->implode(' / ') . ($d->short_name ? " ({$d->short_name})" : ''));
        $unmapped = collect($unitMap)->filter(fn ($id) => !$id)->count();
    @endphp
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-8">
                        <h1>ตัวอย่างการนำเข้า</h1>
                        <p class="text-muted mb-0">{{ $fileName }} · ยังไม่ได้บันทึกอะไรลงระบบ</p>
                    </div>
                    <div class="col-sm-4">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('inventory_import.index') }}">นำเข้าไฟล์สำรวจ</a></li>
                            <li class="breadcrumb-item active">ตัวอย่าง</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    @foreach ([
                        ['แถวในไฟล์', $plan['rows'], 'bg-secondary'],
                        ['อัปเดตของเดิม', count($plan['update']), 'bg-info'],
                        ['เพิ่มใหม่', count($plan['create']), 'bg-success'],
                        ['ข้าม', count($plan['skip']), 'bg-warning'],
                        ['ของเดิมที่ไม่อยู่ในไฟล์ (ไม่ลบ)', $plan['not_in_file'], 'bg-light'],
                    ] as [$label, $n, $bg])
                        <div class="col-6 col-md">
                            <div class="small-box {{ $bg }}">
                                <div class="inner"><h3>{{ number_format($n) }}</h3><p>{{ $label }}</p></div>
                            </div>
                        </div>
                    @endforeach
                </div>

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

                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header"><h3 class="card-title">2. ยี่ห้อที่จะสร้างใหม่ ({{ count($plan['new_brands']) }})</h3></div>
                            <div class="card-body">{{ $plan['new_brands'] ? implode(', ', $plan['new_brands']) : '-' }}</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header"><h3 class="card-title">3. โครงการที่จะสร้างใหม่ ({{ count($plan['new_projects']) }})</h3></div>
                            <div class="card-body">
                                @forelse ($plan['new_projects'] as $p)<div>{{ $p }}</div>@empty - @endforelse
                            </div>
                        </div>
                    </div>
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

                <div class="card card-outline card-primary">
                    <div class="card-body">
                        <form action="{{ route('inventory_import.apply', $token) }}" method="POST"
                              onsubmit="return confirm('ยืนยันนำเข้า: อัปเดต {{ count($plan['update']) }} · เพิ่มใหม่ {{ count($plan['create']) }} รายการ?')">
                            @csrf
                            <button type="submit" class="btn btn-primary" @disabled(!$plan['update'] && !$plan['create'])>ยืนยันนำเข้า</button>
                            <a href="{{ route('inventory_import.index') }}" class="btn btn-default ml-2">ยกเลิก</a>
                            <small class="text-muted d-block mt-2">แนะนำให้สำรองฐานข้อมูลก่อนกดยืนยัน · ระบบคำนวณแผนใหม่อีกครั้งตอนกดยืนยัน</small>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
