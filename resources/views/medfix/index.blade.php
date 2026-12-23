@extends('layouts.adminlte')

@section('title', 'รายการแจ้งซ่อม')

@section('style')
    <!-- Style (Page) -->
    <!-- DataTables-->
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">
@endsection

@section('content')
    <div class="content-wrapper">
        <x-page-hero art="repair" subtitle="งานแจ้งซ่อมของหน่วยที่คุณดูแล ติดตามสถานะได้จากตารางด้านล่าง">
            <x-slot:title>รายการแจ้งซ่อม</x-slot:title>
            <x-slot:crumbs>
                <li class="breadcrumb-item"><a href="/dashboard">แดชบอร์ด</a></li>
                <li class="breadcrumb-item active">รายการแจ้งซ่อม</li>
            </x-slot:crumbs>
        </x-page-hero>

        <!-- Main content -->
        <section class="content">
            {{-- 2.15.5: เอาการ์ดสรุปออก (พี่สั่ง — เหลือเฉพาะหน้าแดชบอร์ด) --}}


            <!-- Default box -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">รายการแจ้งซ่อม</h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse" title="Collapse">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">

                    <table id="example1" class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th class="mf-rownum" data-searchable="false">#</th>
                                <th>สินทรัพย์</th>
                                <th>เลขครุภัณฑ์ / หมายเลขซีเรียล</th>
                                <th>ผู้แจ้ง</th>
                                <th>อาการเบื้องต้น</th>
                                <th>สถานะ</th>
                                <th>เพิ่มเติม</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($medfixes as $medfix)
                                <tr>
                                    <td data-order="{{ $medfix->id }}">{{ $loop->iteration }}</td>
                                    <td><a href="{{ route('inventorys.edit', $medfix->inv_id) }}">{{ $medfix->inventory->brand->brand_name }} ({{ $medfix->inventory->type_label }})<br><span>{{ $medfix->inventory->inv_model }}</span></a></td>
                                    <td>เลขครุภัณฑ์: {{ $medfix->inventory->inv_rtaf_serial }}<br>ซีเรียล: {{ $medfix->inventory->inv_serial_number }}</td>
                                    {{-- 2.15.1: ชื่อผู้แจ้ง + หน่วย ถูกบีบเหลือคำละบรรทัด (ยาว 7 บรรทัด) → กันความกว้างขั้นต่ำ, อาการลด 30% → 24% --}}
                                    <td style="min-width: 11rem">{{ $medfix->user->rank.$medfix->user->fname.' '.$medfix->user->lname }}<br>{{ $medfix->userorg->gong." ".$medfix->userorg->panag }}</td>
                                    <td style="width: 24%">{{ $medfix->medfix_detail }}</td>
                                    <td>
                                        @if ($medfix->medfix_status == 0)
                                        <span class="badge badge-warning">{{ translateStatus($medfix->medfix_status) }}</span>
                                        @endif
                                        @if ($medfix->medfix_status == 1)
                                        <span class="badge badge-success">{{ translateStatus($medfix->medfix_status) }}</span>
                                        @endif
                                        @if ($medfix->medfix_status == 2)
                                        <span class="badge badge-secondary">{{ translateStatus($medfix->medfix_status) }}</span>
                                        @endif
                                        @if ($medfix->medfix_status == 3)
                                        <span class="badge badge-secondary">{{ translateStatus($medfix->medfix_status) }}</span>
                                        @endif
                                    </td>
                                    <td style="width: 8%">
                                        <!-- Button trigger modal -->
                                        <a href="{{ route('inventory', $medfix->inv_id) }}" target="_blank" rel="noopener" class="mf-ibtn" title="ดู" aria-label="ดู"><i class="far fa-eye" aria-hidden="true"></i></a>
                                        <a href="{{ route('medfix.destroy', $medfix->id) }}" class="mf-ibtn is-danger" data-confirm-delete="true" title="ลบ" aria-label="ลบ"><i class="far fa-trash-alt" aria-hidden="true"></i></a>
                                        <!-- Modal -->

                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <!-- /.card-body -->
                <div class="card-footer">
                </div>
                <!-- /.card-footer-->
            </div>
            <!-- /.card -->

        </section>
        <!-- /.content -->
    </div>
@endsection


@section('scripts')
    <!-- Script(Page) -->
    <!-- DataTables  & Plugins-->
    <!-- Page specific script-->
    <script>
        $(function() {
            $("#example1").DataTable({
                "responsive": true,
                "lengthChange": false,
                "autoWidth": false,
                "order": [[ 0, "desc" ]],
                "buttons": [
                    // ตัดคอลัมน์สุดท้าย (ปุ่มจัดการ) ออกจากไฟล์ที่ส่งออก
                    { extend: 'excel', text: '<i class="far fa-file-excel" aria-hidden="true"></i> ส่งออก Excel', exportOptions: { columns: ':not(:last-child)' } },
                    { extend: 'print', text: '<i class="fas fa-print" aria-hidden="true"></i> พิมพ์', exportOptions: { columns: ':not(:last-child)' } }
                ]
            }).buttons().container().appendTo('#example1_wrapper .col-md-6:eq(0)');
            $('#example2').DataTable({
                "paging": true,
                "lengthChange": false,
                "searching": false,
                "ordering": true,
                "info": true,
                "autoWidth": false,
                "responsive": true,
            });
        });
    </script>


@endsection
