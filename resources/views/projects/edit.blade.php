@extends('layouts.adminlte')

@section('style')
    <!-- Style (Page) -->
@endsection

@section('title', 'แก้ไขโครงการจัดซื้อ')

@section('content')
<form action="{{route('projects.update', $project->id)}}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <x-page-hero :back="'/projects_index'" icon="pen" :compact="true">
            <x-slot:title>บันทึกข้อมูลโครงการจัดซื้อ</x-slot:title>
            <x-slot:crumbs>
                <li class="breadcrumb-item"><a href="/dashboard">แดชบอร์ด</a></li>
                <li class="breadcrumb-item active">แก้ไขโครงการจัดซื้อ</li>
            </x-slot:crumbs>
        </x-page-hero>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <div class="row">
                <!-- left column -->
                    <div class="col-md-12">
                          <!-- jquery validation -->
                        <div class="card card-warning">
                            <div class="card-header">
                                <h3 class="card-title"><i class="far fa-clipboard mr-2 text-muted"></i>ข้อมูลโครงการ</h3>
                            </div>
                                <!-- /.card-header -->
                                <!-- form start -->                        
                                <div class="card-body">
                                    <div class="form-group">
                                        <label for="project_name">ชื่อโครงการ</label>
                                        <input type="text" name="project_name" class="form-control" id="project_name" value="{{ $project->project_name }}" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="project_detail">รายละเอียดโครงการ</label>
                                        <textarea name="project_detail" class="form-control" id="project_detail">{{ $project->project_detail }}</textarea>
                                    </div>
                                    <div class="form-group">
                                        <label for="project_company">บริษัทห้างร้านผู้จำหน่าย</label>
                                        <input type="text" name="project_company" class="form-control" id="project_company" value="{{ $project->project_company }}" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="project_company_contact">เบอร์โทรติดต่อ</label>
                                        <input type="text" name="project_company_contact" class="form-control" id="project_company_contact" value="{{ $project->project_company_contact }}" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="project_file">อัปโหลดไฟล์ <small class="text-muted">(PDF, รูปภาพ, Word, Excel ไม่เกิน 10 MB)</small></label>
                                        <div class="input-group">
                                            <div class="custom-file">
                                                <input type="file" class="custom-file-input" id="project_file" name="project_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
                                                <label class="custom-file-label" for="project_file">เลือกไฟล์ใหม่ (ถ้าต้องการเปลี่ยน)</label>
                                            </div>
                                        </div>
                                        @if ($project->project_file)
                                            <div class="mt-2">
                                                <small class="form-text text-muted"><i class="fas fa-paperclip mr-1"></i>ไฟล์ปัจจุบัน:
                                                    @if (\App\Http\Controllers\ProjectController::isStoredFile($project->project_file))
                                                        <a href="{{ route('projects.file', $project, false) }}">{{ \App\Http\Controllers\ProjectController::displayName($project->project_file) }}</a>
                                                    @else
                                                        {{ $project->project_file }} <span class="text-muted">(บันทึกไว้แค่ชื่อ ไม่มีไฟล์ในระบบ — อัปโหลดใหม่ได้)</span>
                                                    @endif
                                                </small>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="form-group">
                                        <label for="project_date">วันอนุมัติโครงการ</label>
                                        <input type="date" name="project_date" class="form-control" id="project_date" value="{{ $project->project_date }}">
                                    </div>
                                    {{-- ลบ checkbox "I agree to the terms of service" — เศษ template AdminLTE
                                         ไม่ได้ใช้ใน controller (unchecked ก็ไม่ถูกส่งอยู่แล้ว) --}}
                                </div>
                                <!-- /.card-body -->
                                <div class="card-footer">
                                    <button type="submit" class="btn btn-warning"><i class="fas fa-save mr-1"></i> บันทึกการแก้ไข</button>
                                </div>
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
        $(function () {
            bsCustomFileInput.init();
        });
    </script>
@endsection
