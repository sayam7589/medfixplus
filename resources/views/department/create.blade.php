@extends('layouts.adminlte')

@section('title', 'หน่วยปฏิบัติงาน')

@section('style')
    <!-- Style (Page) -->
    <!-- DataTables-->
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">
@endsection

@section('content')
    <div class="content-wrapper">
        <x-page-hero art="unit" subtitle="รายชื่อกองและแผนกที่ใช้ในระบบ ใช้กำหนดสิทธิ์ผู้ใช้และระบุหน่วยของสินทรัพย์">
            <x-slot:title>หน่วยปฏิบัติงาน</x-slot:title>
            <x-slot:crumbs>
                <li class="breadcrumb-item"><a href="/dashboard">แดชบอร์ด</a></li>
                <li class="breadcrumb-item active">หน่วยปฏิบัติงาน</li>
            </x-slot:crumbs>
        </x-page-hero>

        <!-- Main content -->
        <section class="content">
            {{-- 2.15.5: เอาการ์ดสรุปออก (พี่สั่ง — เหลือเฉพาะหน้าแดชบอร์ด) --}}
            <!-- Default box -->
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                        <form action="{{ route('department.store') }}" method="POST">
                            @csrf
                            <!-- jquery validation -->
                            <div class="card card-primary">
                                <div class="card-header">
                                    <h3 class="card-title"><span class="mf-sec-ic" aria-hidden="true"><i class="fas fa-building"></i></span>เพิ่มกอง/แผนก</h3>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <!-- Gong Dropdown -->
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="gong_select">กอง</label>
                                        
                                                <!-- Select dropdown for predefined gong options -->
                                                <select id="gong_select" name="gong" class="form-control" onchange="checkInputType()">
                                                    <option disabled>เลือกจากรายการ</option>
                                                    @foreach($gongs as $gong)
                                                        <option value="{{ $gong->gong }}">{{ $gong->gong }}</option>
                                                    @endforeach
                                                    <option value="0">อื่นๆ</option>
                                                </select>
                                        
                                                <!-- Input field for custom value -->
                                                <input type="text" id="gong_input" class="form-control" name='gong' placeholder="โปรดระบุชื่อกอง" aria-label="ชื่อกอง (ระบุเอง)" oninput="checkInputType()" style="display:none;">
                                        
                                            </div>
                                        </div>
                                                           
                        
                                        <!-- Panag Input and Submit Button -->
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="panag">แผนก</label>
                                                <div class="d-flex align-items-center">
                                                    <input id="panag" name="panag" type="text" class="form-control mr-2" placeholder="ชื่อแผนก" required>
                                                    <button type="submit" class="btn btn-primary text-nowrap"><i class="fas fa-plus mr-1"></i> เพิ่ม</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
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
                    <h3 class="card-title">หน่วยปฏิบัติงาน</h3>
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
                                <th class="mf-rownum" data-searchable="false">ลำดับ</th>
                                <th>กอง</th>
                                <th>แผนก</th>
                                <th>ฝ่าย</th>
                                <th>ชื่อย่อ (role)</th>
                                <th>เพิ่มเติม</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php($rowNo = 0)
                            @foreach ($departments as $department)
                                {{-- แถวที่ไม่มีกองไม่แสดง (เดิมยังพิมพ์ <tr> ที่มีช่องไม่ครบ ทำให้ตารางเพี้ยน) --}}
                                @if($department->gong != "")
                                <tr>
                                        <td data-order="{{ $department->id }}">{{ ++$rowNo }}</td>
                                        <td>{{ $department->gong }}</td>
                                        @if($department->panag != "")
                                            <td>{{ $department->panag }}</td>
                                        @else
                                            <td>-</td>
                                        @endif
                                        {{-- ฝ่าย + ชื่อย่อ: แยกแถวที่กอง/แผนกซ้ำกันได้ และชื่อย่อคือชื่อ role ที่ใช้ให้สิทธิ์ --}}
                                        <td>{{ $department->fay ?: '-' }}</td>
                                        <td>{{ $department->short_name ?: '-' }}</td>
                                    <td>
                                        <!-- Button trigger modal -->
                                        <button type="button" class="mf-ibtn" data-toggle="modal" data-target="#exampleModal-{{ $department->id }}" title="แก้ไข" aria-label="แก้ไข"><i class="far fa-edit" aria-hidden="true"></i></button>
                                        <a href="{{ route('department.destroy', $department->id) }}" class="mf-ibtn is-danger" data-confirm-delete="true" title="ลบ" aria-label="ลบ"><i class="far fa-trash-alt" aria-hidden="true"></i></a>
                                        <!-- Modal -->
                                        <form name="f{{ $department->id }}" id="f{{ $department->id }}" action="{{ route('department.update', $department->id) }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal fade" id="exampleModal-{{ $department->id }}" tabindex="-1" role="dialog"
                                                aria-labelledby="exampleModalLabel" aria-hidden="true">
                                                <div class="modal-dialog" role="document">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title"><i class="fas fa-pen mr-2 text-muted"></i>แก้ไขกอง/แผนก</h5>
                                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                <span aria-hidden="true">&times;</span>
                                                            </button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <label for="gong_select">กอง</label>
                                                            <input type="text" name="gong" id="gong" class="form-control" value="{{ $department->gong }}">
                                                        </div>
                                                        <div class="modal-body">
                                                            <label for="panag">แผนก</label>
                                                            <input type="text" name="panag" id="panag" class="form-control" value="{{ $department->panag }}">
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
                                @endif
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


<script>
    function checkInputType() {
        var selectField = document.getElementById('gong_select');
        var inputField = document.getElementById('gong_input');

        // If user selects an option from the dropdown, show the input as hidden
        if (selectField.value) {
            inputField.style.display = 'none';
            inputField.disabled = true;
            selectField.disabled = false;
        } 
        if (selectField.value == "0"){
            inputField.style.display = 'block'; // Show input if no selection
            inputField.disabled = false;
        }
    }

    // Initialize the form with input visible and select disabled
    window.onload = checkInputType;
</script>


@endsection
