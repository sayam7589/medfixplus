@extends('layouts.adminlte')

@section('title', 'สิทธิ์การใช้งาน')

@section('style')
    <!-- Style (Page) -->
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">
@endsection

@section('content')
    <div class="content-wrapper">
        <x-page-hero art="users" subtitle="กำหนดบทบาทและหน่วยที่ผู้ใช้แต่ละคนเข้าถึงได้">
            <x-slot:title>สิทธิ์การใช้งาน</x-slot:title>
            <x-slot:crumbs>
                <li class="breadcrumb-item"><a href="/dashboard">แดชบอร์ด</a></li>
                <li class="breadcrumb-item active">สิทธิ์การใช้งาน</li>
            </x-slot:crumbs>
        </x-page-hero>

        <!-- Main content -->
        <section class="content">
            {{-- 2.11.0: การ์ดสรุปจากข้อมูลจริง --}}
            <div class="container-fluid">
                <div class="row mf-kpi-row">
                    <x-stat label="ผู้ใช้ทั้งหมด" :value="$userStats['total']" icon="users" tone="primary" />
                    <x-stat label="superadmin" :value="$userStats['superadmin']" sub="จัดการได้ทุกหน่วย" icon="crown" tone="warning" />
                    <x-stat label="admin" :value="$userStats['admin']" sub="จัดการเฉพาะหน่วยตัวเอง" icon="user-shield" tone="info" />
                    <x-stat label="ยังไม่ได้ผูกหน่วย" :value="$userStats['no_unit']" sub="ยังไม่มีสิทธิ์หน่วยใด" icon="user-clock" :tone="$userStats['no_unit'] ? 'warning' : 'success'" />
                </div>
            </div>

            <!-- Default box -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">สิทธิ์การใช้งาน</h3>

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
                                <th>ชื่อผู้ใช้</th>
                                <th>ตำแหน่ง</th>
                                <th>สิทธิ์การใช้งาน</th>
                                <th>จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $user)
                            <tr>
                                <td>{{ $user->id }}</td>
                                <td>{{ $user->rank.$user->fname." ".$user->lname }}</td>
                                <td>{{ $user->position }}</td>
                                <td>
                                    @php
                                        $roles = $user->getRoleNames();
                                    @endphp
                                    @foreach ($roles as $role)
                                        @if ($role == "user")
                                            <span class="right badge badge-info">{{ $role }}</span>
                                        @elseif ($role == "admin")
                                            <span class="right badge badge-warning">{{ $role }}</span>
                                        @elseif ($role == "superadmin")
                                            <span class="right badge badge-danger">{{ $role }}</span>
                                        @else
                                            <span class="right badge badge-secondary">{{ $role }}</span>
                                        @endif
                                    @endforeach
                                </td>
                                <td>
                                    <a href="{{ route('users.permissions.edit', $user->id) }}" class="mf-ibtn" title="แก้ไข" aria-label="แก้ไข"><i class="far fa-edit" aria-hidden="true"></i></a>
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
    <!-- DataTables  & Plugins -->
<!-- Page specific script -->
<script>
    $(function () {
      $("#example1").DataTable({
        "responsive": true, "lengthChange": false, "autoWidth": false,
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
