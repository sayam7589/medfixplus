@extends('layouts.adminlte')

@section('title', 'วิธีแก้ไข')

@section('style')
    <!-- Style (Page) -->
    <!-- DataTables-->
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">
@endsection

@section('content')
    <div class="content-wrapper">
        <x-page-hero art="problem" subtitle="ตัวเลือก “วิธีแก้ไข” ที่ใช้ตอนบันทึกผลการซ่อม">
            <x-slot:title>วิธีแก้ไข</x-slot:title>
            <x-slot:crumbs>
                <li class="breadcrumb-item"><a href="/dashboard">แดชบอร์ด</a></li>
                <li class="breadcrumb-item active">วิธีแก้ไข</li>
            </x-slot:crumbs>
        </x-page-hero>

        <!-- Main content -->
        <section class="content">
            {{-- 2.11.0: การ์ดสรุปจากข้อมูลจริง --}}
            <div class="container-fluid">
                <div class="row mf-kpi-row">
                    <x-stat label="ตัวเลือกทั้งหมด" :value="$optionStats['total']" icon="list-ul" tone="primary" col="col-lg-4 col-6" />
                    <x-stat label="ถูกเลือกในงานซ่อม" :value="$optionStats['times']" sub="ครั้ง · ใช้แล้ว {{ number_format($optionStats['used']) }} ตัวเลือก" icon="clipboard-check" tone="success" col="col-lg-4 col-6" />
                    <x-stat label="ใช้บ่อยที่สุด" :value="$optionStats['top_name'] ?? '-'" :sub="$optionStats['top_name'] ? number_format($optionStats['top_count']) . ' ครั้ง' : 'ยังไม่มีข้อมูล'" icon="star" tone="warning" col="col-lg-4 col-12" class="is-text" />
                </div>
            </div>
            <!-- Default box -->
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8 col-lg-6">
                            <form action="{{ route('problem_solving.store') }}" method="POST">
                                @csrf
                                <label for="solving_title">เพิ่มวิธีแก้ไข: </label>
                                <div class="input-group mf-add-row">{{-- 2.15.1: ช่องเพิ่มขนาดเท่าช่องกรอกอื่น --}}
                                    <input id="solving_title" name="solving_title" type="text" class="form-control"
                                        placeholder="รายละเอียด" required>
                                    <span class="input-group-append">
                                        <button type="submit" class="btn btn-primary"><i class="fas fa-plus mr-1" aria-hidden="true"></i>เพิ่ม</button>
                                    </span>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <!-- /.card-body -->
            </div>
            <!-- /.card -->

            <!-- Default box -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">วิธีแก้ไข</h3>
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
                                <th>ลำดับ</th>
                                <th>วิธีแก้ไข</th>
                                <th>เพิ่มเติม</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($solvings as $solving)
                                <tr>
                                    <td>{{ $solving->id }}</td>
                                    <td>{{ $solving->solving_title }}</td>
                                    <td>
                                        <!-- Button trigger modal -->
                                        <button type="button" class="mf-ibtn" data-toggle="modal" data-target="#exampleModal-{{ $solving->id }}" title="แก้ไข" aria-label="แก้ไข"><i class="far fa-edit" aria-hidden="true"></i></button>
                                        <a href="{{ route('problem_solving.destroy', $solving->id) }}" class="mf-ibtn is-danger" data-confirm-delete="true" title="ลบ" aria-label="ลบ"><i class="far fa-trash-alt" aria-hidden="true"></i></a>
                                        <!-- Modal -->
                                        <form name="f{{ $solving->id }}" id="f{{ $solving->id }}" action="{{ route('problem_solving.update', $solving->id) }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal fade" id="exampleModal-{{ $solving->id }}" tabindex="-1" role="dialog"
                                                aria-labelledby="exampleModalLabel" aria-hidden="true">
                                                <div class="modal-dialog" role="document">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title"><i class="fas fa-pen mr-2 text-muted"></i>แก้ไขวิธีแก้ไข</h5>
                                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                <span aria-hidden="true">&times;</span>
                                                            </button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <input type="text" name="solving" class="form-control" aria-label="วิธีแก้ไข" value="{{ $solving->solving_title }}">
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-default" data-dismiss="modal">ปิด</button>
                                                            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1" aria-hidden="true"></i>บันทึกการแก้ไข</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </form>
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
