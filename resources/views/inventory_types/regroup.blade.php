@extends('layouts.adminlte')

@section('title', 'จัดกลุ่มประเภทสินทรัพย์')

@section('content')
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-8">
                        <h1>จัดกลุ่มประเภทสินทรัพย์ (ประเภทเดิม → 3 กลุ่มใหม่)</h1>
                    </div>
                    <div class="col-sm-4">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="/dashboard">หน้าหลัก</a></li>
                            <li class="breadcrumb-item active">จัดกลุ่มประเภทสินทรัพย์</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="callout callout-info">
                    <p class="mb-1">สินทรัพย์ที่ยังใช้ประเภทเดิมทั้งหมด <strong>{{ number_format($legacyTotal) }}</strong> รายการ
                        — คอมพิวเตอร์ดูจากรุ่น CPU · อุปกรณ์อื่นถ้าตรงกับ 14 รายการใช้รายการนั้น ไม่ตรงเป็น "อื่นๆ" + ชื่อเดิม</p>
                    <p class="mb-0 text-muted">ติ๊กเฉพาะกลุ่มที่เห็นด้วยแล้วกด "ยืนยันย้าย" · กลุ่มที่ไม่ติ๊กจะไม่ถูกแตะ · ย้ายแล้วแก้รายตัวได้ในหน้าแก้ไข</p>
                </div>

                @error('keys')<div class="alert alert-danger">{{ $message }}</div>@enderror

                <div class="card">
                    <div class="card-header"><h3 class="card-title">ข้อเสนอของระบบ</h3></div>
                    <form action="{{ route('inventory_types.regroup.apply') }}" method="POST" id="regroupForm">
                        @csrf
                        <div class="card-body table-responsive p-0">
                            <table class="table table-hover table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:40px"><input type="checkbox" id="check-all" aria-label="เลือกทั้งหมด"></th>
                                        <th>ประเภทเดิม</th>
                                        <th>ย้ายไปเป็น</th>
                                        <th>เหตุผล</th>
                                        <th class="text-right">จำนวน</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($plan as $row)
                                        <tr>
                                            <td><input type="checkbox" name="keys[]" value="{{ $row['key'] }}" class="row-key" data-count="{{ $row['count'] }}"></td>
                                            <td>{{ $row['from'] }}</td>
                                            <td>{{ $row['other'] ? 'อื่นๆ: ' . $row['other'] : $row['to'] }}</td>
                                            <td class="text-muted">{{ $row['reason'] }}</td>
                                            <td class="text-right">{{ number_format($row['count']) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center text-muted py-4">ไม่มีสินทรัพย์ประเภทเดิมที่ระบบเสนอได้แล้ว</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if ($plan->isNotEmpty())
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary"
                                    id="regroupSubmit">ยืนยันย้าย</button>
                            </div>
                        @endif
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
    document.getElementById('check-all')?.addEventListener('change', function () {
        document.querySelectorAll('.row-key').forEach(cb => cb.checked = this.checked);
    });
    (function () {
        var f = document.getElementById('regroupForm');
        if (!f) return;
        f.addEventListener('submit', function (e) {
            e.preventDefault();
            var picked = [...document.querySelectorAll('.row-key:checked')];
            var total = picked.reduce((a, cb) => a + Number(cb.dataset.count || 0), 0);
            var swalOk = typeof Swal !== 'undefined';
            if (!picked.length) {
                swalOk ? Swal.fire({ icon: 'info', title: 'ยังไม่ได้เลือกกลุ่ม', text: 'ติ๊กกลุ่มที่เห็นด้วยก่อนกดยืนยันย้าย', confirmButtonColor: '#0c7187', confirmButtonText: 'ตกลง' })
                       : alert('ติ๊กกลุ่มที่เห็นด้วยก่อนกดยืนยันย้าย');
                return;
            }
            var msg = 'ย้ายประเภท ' + picked.length + ' กลุ่ม รวม ' + total.toLocaleString('th-TH') + ' รายการ';
            if (!swalOk) { if (confirm(msg + '?')) f.submit(); return; }
            Swal.fire({
                icon: 'question', title: 'ยืนยันย้ายประเภท?',
                html: '<b style="font-size:1.4rem;color:#0c5566">' + total.toLocaleString('th-TH') + '</b> รายการ จาก ' + picked.length + ' กลุ่มที่เลือก'
                    + '<p style="font-size:.85rem;color:#64748b;margin:.6rem 0 0">ย้ายแล้วแก้รายตัวได้ในหน้าแก้ไขสินทรัพย์</p>',
                showCancelButton: true, reverseButtons: true, focusCancel: true,
                confirmButtonText: 'ย้ายเลย', cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#0c7187', cancelButtonColor: '#94a3b8',
            }).then(r => { if (r.isConfirmed) f.submit(); });
        });
    })();
</script>
@endsection
