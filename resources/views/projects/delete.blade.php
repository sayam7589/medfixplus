@extends('layouts.adminlte')

@section('style')
    <!-- Style (Page) -->
    
@endsection

@section('title', 'โครงการจัดซื้อ')

@section('content')
<form>
    @csrf
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>ยืนยันการลบข้อมูล</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="/dashboard">หน้าหลัก</a></li>
                            <li class="breadcrumb-item active">ยืนยันการลบข้อมูล</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <div class="row">
                <!-- left column -->
                    <div class="col-md-12">
                          <!-- jquery validation -->
                        <div class="card card-primary">
                            <div class="card-header bg-danger">
                                <h3 class="card-title">ยืนยันการลบข้อมูล</h3>
                            </div>
                                <!-- /.card-header -->
                                <!-- form start -->                        
                                <div class="card-body">
                                    <div class="form-group">
                                        <label for="project_name">ชื่อโครงการ</label>
                                        <input type="text" name="project_name" class="form-control" id="project_name" value="{{ $project->project_name }}" readonly>
                                    </div>
                                    <div class="form-group">
                                        <label for="project_detail">รายละเอียดโครงการ</label>
                                        <textarea name="project_detail" class="form-control" id="project_detail"readonly>{{ $project->project_detail }}</textarea>
                                    </div>
                                    <div class="form-group">
                                        <label for="project_company">บริษัทห้างร้านผู้จำหน่าย</label>
                                        <input type="text" name="project_company" class="form-control" id="project_company" value="{{ $project->project_company }}" readonly>
                                    </div>
                                    <div class="form-group">
                                        <label for="project_company_contact">เบอร์โทรติดต่อ</label>
                                        <input type="text" name="project_company_contact" class="form-control" id="project_company_contact" value="{{ $project->project_company_contact }}" readonly>
                                    </div>
                                    <div class="form-group">
                                        <label>ไฟล์โครงการ</label>
                                        <input type="text" class="form-control" value="{{ $project->project_file ?: '-' }}" readonly>
                                    </div>
                                    <div class="form-group">
                                        <label for="project_date">วันอนุมัติโครงการ</label>
                                        <input type="date" name="project_date" class="form-control" id="project_date" value="{{ $project->project_date }}" readonly>
                                    </div>
                                    {{-- ห้ามลบโครงการที่ยังมีสินทรัพย์ (ถ้าลบ สินทรัพย์ทั้งโครงการจะหายตาม) --}}
                                    @if ($inUse > 0)
                                        <div class="alert alert-warning mb-0" id="projectInUse">
                                            <i class="fas fa-lock mr-1"></i>
                                            ลบไม่ได้: ยังมีสินทรัพย์อยู่ในโครงการนี้ <strong>{{ number_format($inUse) }}</strong> รายการ
                                            — ย้ายสินทรัพย์ไปโครงการอื่นหรือลบสินทรัพย์ก่อน
                                        </div>
                                    @else
                                        <a href="{{ route('projects.confirm', $project->id) }}" class="btn btn-danger delete-btn" data-confirm-delete="true">ยืนยันการลบ</a>
                                    @endif
                                </div>
                                <!-- /.card-body -->
           
                        </div>
                        <!-- /.card -->
                    </div>
                    <!--/.col (left) -->
                </div>
                <!-- /.row -->
            </div><!-- /.container-fluid -->
        </section>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->  
</form>    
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
            "buttons": ["excel", { extend: 'print', text: 'PDF' }]
        });
        table.buttons().container().appendTo('#example1_wrapper .col-md-6:eq(0)');
    });
</script>

@endsection
