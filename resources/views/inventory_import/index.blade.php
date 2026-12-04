@extends('layouts.adminlte')

@section('title', 'นำเข้าไฟล์สำรวจคอมพิวเตอร์')

@section('content')
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-8"><h1>นำเข้าไฟล์สำรวจคอมพิวเตอร์</h1></div>
                    <div class="col-sm-4">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="/dashboard">หน้าหลัก</a></li>
                            <li class="breadcrumb-item active">นำเข้าไฟล์สำรวจ</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                @if ($r = session('importResult'))
                    <div class="alert alert-success">
                        <h5 class="mb-2">นำเข้าเรียบร้อย</h5>
                        แถวในไฟล์ {{ number_format($r['rows']) }} ·
                        อัปเดต <strong>{{ number_format($r['updated']) }}</strong> ·
                        เพิ่มใหม่ <strong>{{ number_format($r['created']) }}</strong> ·
                        ข้าม {{ number_format($r['skipped']) }} ·
                        ยี่ห้อใหม่ {{ $r['brands'] }} · โครงการใหม่ {{ $r['projects'] }}<br>
                        รายการเดิมที่ไม่อยู่ในไฟล์ {{ number_format($r['not_in_file']) }} รายการ (คงไว้ตามเดิม ไม่ได้ลบ)
                    </div>
                @endif

                <div class="card">
                    <div class="card-body">
                        <form action="{{ route('inventory_import.upload') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="form-group">
                                <label for="file">ไฟล์สำรวจ (.xlsx หรือ .csv UTF-8)</label>
                                <input type="file" name="file" id="file" class="form-control-file" accept=".xlsx,.csv" required>
                                @error('file')<small class="text-danger d-block mt-1">{{ $message }}</small>@enderror
                            </div>
                            <button type="submit" class="btn btn-primary">อัปโหลดและดูตัวอย่าง</button>
                        </form>
                    </div>
                </div>

                <div class="callout callout-info">
                    <h5>ระบบทำอะไรบ้าง</h5>
                    <ul class="mb-0">
                        <li>อ่านแผ่นงาน <strong>COMPUTER</strong> (ไฟล์ .xlsx) หรือไฟล์ .csv ที่ใช้หัวตารางแบบเดียวกัน — แผ่นอื่นไม่อ่าน</li>
                        <li>จับคู่กับบัญชีสินทรัพย์เดิมด้วย <strong>Serial → MAC Address → ชื่อเครื่อง</strong> ตามลำดับ · ค่าที่ซ้ำกันในไฟล์จะไม่ใช้จับคู่</li>
                        <li>เจอของเดิม = <strong>อัปเดต</strong> เฉพาะช่องที่ไฟล์มีค่า (ช่องว่างในไฟล์ไม่ลบของเดิม, ไม่ย้ายหน่วย) · ไม่เจอ = <strong>เพิ่มใหม่</strong></li>
                        <li>ประเภท: ชื่อตรงกับรายการในระบบใช้เลย · Desktop/Labtop ดูจากรุ่น CPU · ไม่ตรง = "อื่นๆ" + ชื่อในไฟล์</li>
                        <li><strong>ไม่ลบ</strong>รายการเดิมที่ไม่อยู่ในไฟล์ · ยังไม่บันทึกอะไรจนกว่าจะกด "ยืนยันนำเข้า" ในหน้าถัดไป</li>
                    </ul>
                </div>
            </div>
        </section>
    </div>
@endsection
