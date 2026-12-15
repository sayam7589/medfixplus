@extends('layouts.adminlte')

@section('style')
    <!-- Style (Page) -->
@endsection

@section('title', 'เพิ่มโครงการจัดซื้อ')

@section('content')
    <form action="{{ route('projects.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <!-- Content Wrapper. Contains page content -->
        <div class="content-wrapper">
            <x-page-hero :back="'/projects_index'" icon="file-signature" :compact="true">
                <x-slot:title>เพิ่มโครงการจัดซื้อ</x-slot:title>
                <x-slot:crumbs>
                    <li class="breadcrumb-item"><a href="/dashboard">แดชบอร์ด</a></li>
                    <li class="breadcrumb-item active">เพิ่มโครงการจัดซื้อ</li>
                </x-slot:crumbs>
            </x-page-hero>


            <!-- Main content -->
            <section class="content">
                <div class="container-fluid">
                    <div class="row">
                        <!-- left column -->
                        <div class="col-md-12">
                            <!-- jquery validation -->
                            <div class="card card-primary">
                                <div class="card-header">
                                    <h3 class="card-title"><i class="far fa-clipboard mr-2 text-muted"></i>ข้อมูลโครงการ</h3>
                                </div>
                                <!-- /.card-header -->
                                <!-- form start -->
                                    <div class="card-body">
                                        <div class="form-group">
                                            <label for="project_name">ชื่อโครงการ</label>
                                            <input type="text" name="project_name" class="form-control" id="project_name" placeholder="" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="project_detail">รายละเอียดโครงการ</label>
                                            <textarea name="project_detail" class="form-control" id="project_detail" placeholder=""></textarea>
                                        </div>
                                        <div class="form-group">
                                            <label for="project_company">บริษัทห้างร้านผู้จำหน่าย</label>
                                            <input type="text" name="project_company" class="form-control" id="project_company" placeholder="" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="project_company_contact">เบอร์โทรติดต่อ</label>
                                            <input type="text" name="project_company_contact" class="form-control" id="project_company_contact"  placeholder="เบอร์โทรหน่วย" onkeypress="return isNumberKey(event)" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="project_file">อัปโหลดไฟล์ <small class="text-muted">(PDF, รูปภาพ, Word, Excel ไม่เกิน 10 MB)</small></label>
                                            <div class="input-group">
                                                <div class="custom-file">
                                                    <input type="file" class="custom-file-input" id="project_file" name="project_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
                                                    <label class="custom-file-label" for="project_file">เลือกไฟล์</label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label for="project_date">วันอนุมัติโครงการ</label>
                                            <input type="date" name="project_date" class="form-control" id="project_date" placeholder="" required>
                                        </div>

                                    </div>
                                    <!-- /.card-body -->
                                    <div class="card-footer">
                                        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> บันทึก</button>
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
    function isNumberKey(evt) {
        var charCode = evt.which ? evt.which : evt.keyCode;
        // Allow only numbers (0-9)
        if (charCode < 48 || charCode > 57) {
            evt.preventDefault();
            return false;
        }
        return true;
    }
</script>

@endsection
