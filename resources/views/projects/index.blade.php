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

@section('title', 'รายการโครงการจัดซื้อ')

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
    <x-page-hero art="project" subtitle="โครงการจัดซื้อที่ใช้อ้างอิงในบัญชีสินทรัพย์">
        <x-slot:title>รายการโครงการจัดซื้อ</x-slot:title>
        <x-slot:crumbs>
            <li class="breadcrumb-item"><a href="/dashboard">แดชบอร์ด</a></li>
            <li class="breadcrumb-item active">รายการโครงการจัดซื้อ</li>
        </x-slot:crumbs>
    </x-page-hero>

        <section class="content">
            {{-- 2.11.0: การ์ดสรุปจากข้อมูลจริง --}}
            <div class="container-fluid">
                <div class="row mf-kpi-row">
                    <x-stat label="โครงการทั้งหมด" :value="$projectStats['total']" icon="file-signature" tone="primary" />
                    <x-stat label="โครงการที่มีสินทรัพย์" :value="$projectStats['with_assets']" sub="ของหน่วยที่คุณดูแล" icon="link" tone="success" />
                    <x-stat label="สินทรัพย์ที่อ้างอิงโครงการ" :value="$projectStats['assets']" sub="รายการ" icon="boxes" tone="info" />
                    <x-stat label="ยังไม่มีสินทรัพย์" :value="$projectStats['empty']" sub="โครงการที่ยังไม่ถูกอ้างอิง" icon="folder-open" tone="muted" />
                </div>
            </div>
            {{-- 2.15.1: เดิมเป็น class="card-primary" เฉย ๆ (ไม่มี .card) ตารางเลยไม่มีการ์ดครอบ ลอยบนพื้นลายจุด (พี่แจ้ง 17/12) --}}
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">ข้อมูลโครงการจัดซื้อ</h3>
                </div>
                <!-- /.card-header -->
                <div class="card-body">
                    <table id="example1" class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>ลำดับ</th>
                                <th>ชื่อโครงการ</th>
                                <th>บริษัทห้างร้านผู้จำหน่าย</th>
                                <th>วันอนุมัติโครงการ</th>
                                <th>รายละเอียด</th>
                                <th>เบอร์โทรติดต่อ</th>
                                <th>เพิ่มเติม</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($projects as $project)
                                <tr>
                                    <td>{{ $project->id }}</td>
                                    <td>{{ $project->project_name }}</td>
                                    <td>{{ optional($project)->project_company ?? 'ไม่พบข้อมูล' }}</td>
                                    <td>{{ optional($project)->project_date ?? 'ไม่พบข้อมูล' }}</td>
                                    <td>{{ optional($project)->project_detail ?? 'ไม่พบข้อมูล' }}</td>
                                    <td>{{ optional($project)->project_company_contact ?? 'ไม่พบข้อมูล' }}</td>
                                    <td>
                                        {{-- เพิ่ม/แก้/ลบโครงการได้เฉพาะ superadmin --}}
                                        @role('superadmin')
                                        <a href="{{ route('projects.edit', $project->id) }}" class="mf-ibtn" title="แก้ไข" aria-label="แก้ไข"><i class="far fa-edit" aria-hidden="true"></i></a>
                                        <a href="{{ route('projects.delete', $project->id) }}" class="mf-ibtn is-danger delete-btn" title="ลบ" aria-label="ลบ"><i class="far fa-trash-alt" aria-hidden="true"></i></a>
                                        @else
                                        <span class="text-muted">-</span>
                                        @endrole
 
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <!-- /.card-body -->
            </div>
            <!-- /.card -->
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
        // DataTable initialization
        $(function () {
            var table = $('#example1').DataTable({
                "paging": true,
                "lengthChange": false,
                "searching": true,
                "ordering": true,
                "info": true,
                "autoWidth": false,
                "responsive": true,
               "columns": [
                { "visible": true },  // Checkbox column
                { "visible": true },  // ID
                { "visible": true },  // Asset Name
                { "visible": true },  // MAC Address
                { "visible": false }, // Hidden columns in web page
                { "visible": false }, // Hidden columns in web page
                // Add more as needed
                { "visible": true }   // Action buttons
            ],

            "buttons": [
            {
                extend: 'excel',
                text: 'Export to Excel',
                exportOptions: {
                columns: ':not(:last-child)' // Exclude the last column
                }
            }
        ],

        "initComplete": function() {    
            $('.content').show();      // Show the content after DataTable is fully loaded
        }
            
        });
            table.buttons().container().appendTo('#example1_wrapper .col-md-6:eq(0)');
        });
    </script>
@endsection
