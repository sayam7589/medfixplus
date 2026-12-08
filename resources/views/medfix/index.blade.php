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
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>รายการแจ้งซ่อม</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="/dashboard">หน้าหลัก</a></li>
                            <li class="breadcrumb-item active">รายการแจ้งซ่อม</li>
                        </ol>
                    </div>
                </div>
            </div><!-- /.container-fluid -->
        </section>

        <!-- Main content -->
        <section class="content">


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
                                <th>#</th>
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
                                    <td>{{ $medfix->id }}</td>
                                    <td><a href="{{ route('inventorys.edit', $medfix->inv_id) }}">{{ $medfix->inventory->brand->brand_name }} ({{ $medfix->inventory->type_label }})<br><span>{{ $medfix->inventory->inv_model }}</span></a></td>
                                    <td>เลขครุภัณฑ์: {{ $medfix->inventory->inv_rtaf_serial }}<br>ซีเรียล: {{ $medfix->inventory->inv_serial_number }}</td>
                                    <td>{{ $medfix->user->rank.$medfix->user->fname.' '.$medfix->user->lname }}<br>{{ $medfix->userorg->gong." ".$medfix->userorg->panag }}</td>
                                    <td style="width: 30%">{{ $medfix->medfix_detail }}</td>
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
                                        <a href="{{ route('inventory', $medfix->inv_id) }}" target="_blank" rel="noopener" class="btn btn-info btn-sm">ดู</a>
                                        <a href="{{ route('medfix.destroy', $medfix->id) }}" class="btn btn-danger btn-sm" data-confirm-delete="true">ลบ</a>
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
                    { extend: 'excel', text: 'Export to Excel', exportOptions: { columns: ':not(:last-child)' } },
                    { extend: 'print', text: 'PDF', exportOptions: { columns: ':not(:last-child)' } }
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
