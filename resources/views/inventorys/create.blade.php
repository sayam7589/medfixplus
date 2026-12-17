@extends('layouts.adminlte')

@section('style')
    <!-- Style (Page) -->
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
@endsection

@section('title', 'เพิ่มบัญชีสินทรัพย์')

@section('content')
    <form id="myForm" action="{{ route('inventorys.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <!-- Content Wrapper. Contains page content -->
        <div class="content-wrapper">
            <x-page-hero icon="plus" :compact="true" back="/inventorys_index" subtitle="กรอกข้อมูลเครื่องและผู้ถือครอง ช่องที่มีดอกจัน (*) ต้องกรอก">
                <x-slot:title>เพิ่มบัญชีสินทรัพย์</x-slot:title>
                <x-slot:crumbs>
                    <li class="breadcrumb-item"><a href="/dashboard">แดชบอร์ด</a></li>
                    <li class="breadcrumb-item active">เพิ่มบัญชีสินทรัพย์</li>
                </x-slot:crumbs>
            </x-page-hero>

            {{-- 2.15.7: แบบ E — สารบัญหมวดด้านซ้าย + แถบความคืบหน้า · ฟอร์มด้านขวา --}}
            <div class="mf-flayout">
                @include('inventorys._form_nav')
                <div class="mf-fmain">
            <!-- Main content -->
            <section class="content">
                <div class="container-fluid">
                    <div class="row">
                        <!-- left column -->
                        <div class="col-md-12">
                            <!-- jquery validation -->
                            <div class="card card-primary">
                                {{-- 2.15.0: หัวหมวดมีไอคอน + คำแนะนำด้านขวา · ช่องกรอกเรียง 3 คอลัมน์บนจอกว้าง (mf-form-grid) --}}
                                <div class="card-header mf-sec-head">
                                    <h3 class="card-title"><span class="mf-sec-ic" aria-hidden="true"><i class="fas fa-laptop-medical"></i></span>ข้อมูลสินทรัพย์</h3>
                                    <span class="mf-sec-hint">ชื่อเครื่อง ประเภท สเปก และรูปภาพ</span>
                                </div>
                                <!-- /.card-header -->
                                <!-- form start -->
                                <div class="card-body mf-form-sections">
                                    {{-- 2.15.5: จัดช่องเป็นหมวด ๆ ละ 3 คอลัมน์เท่ากัน (เดิมเรียงต่อกันยาว 27 ช่อง ดูกรอกยาก) --}}
                                    <fieldset class="mf-fset" id="fsec-1">
                                        <legend class="mf-fset-title"><i class="fas fa-desktop" aria-hidden="true"></i>ข้อมูลเครื่อง<span class="mf-fset-hint">ชื่อ ประเภท ยี่ห้อ รุ่น</span></legend>
                                        <div class="mf-fgrid">
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_name">ชื่อเครื่อง</label>
                                                <input type="text" name="inv_name" class="form-control" id="inv_name" value="{{ old('inv_name') }}"  placeholder="ชื่อเครื่อง" required>
                                            </div>
                                        </div>
                                            <div class="col-md-6">
                                            @include('inventorys._type_select', ['selectedType' => old('inv_type', $formData['inv_type'] ?? ''), 'selectedOther' => old('inv_type_other', $formData['inv_type_other'] ?? '')])
                                        </div>
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_brand">ยี่ห้อ</label>
                                                <select name="inv_brand" class="form-control" id="inv_brand" required>
                                                    <option value="">-- เลือกยี่ห้อ --</option>
                                                    @foreach($brands as $brand)
                                                    <option value="{{ $brand->id }}" {{ isset($formData['inv_brand']) && $formData['inv_brand'] == $brand->id ? 'selected' : '' }}>
                                                        {{ $brand->brand_name }}
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_model">รุ่น</label>
                                                <input type="text" name="inv_model" class="form-control" id="inv_model" placeholder="รุ่น" required value="{{ isset($formData['inv_model']) ? $formData['inv_model'] : '' }}">
                                            </div>
                                        </div>
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="project_id">ชื่อโครงการ</label>
                                                <select type="hidden" name="project_id" class="form-control" id="project_id" required>
                                                    <option value="">-- เลือกชื่อโครงการ --</option>
                                                    @foreach($inventory as $inv)
                                                    <option value="{{ $inv->id }}" {{ isset($formData['project_id']) && $formData['project_id'] == $inv->id ? 'selected' : '' }}>
                                                        {{ $inv->project_name }}
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_status">สถานะการใช้งาน</label>
                                                <select name="inv_status" class="form-control" id="inv_status">
                                                    <option value="1" {{ isset($formData['inv_status']) && $formData['inv_status'] == '1' ? 'selected' : '' }}>ใช้งาน</option>
                                                    <option value="0" {{ isset($formData['inv_status']) && $formData['inv_status'] == '0' ? 'selected' : '' }}>ไม่ใช้งาน</option>
                                                </select>
                                            </div>
                                        </div>
                                        </div>
                                    </fieldset>
                                    <fieldset class="mf-fset" id="fsec-2">
                                        <legend class="mf-fset-title"><i class="fas fa-barcode" aria-hidden="true"></i>เลขประจำเครื่อง<span class="mf-fset-hint">ใช้ตรวจเครื่องซ้ำ</span></legend>
                                        <div class="mf-fgrid">
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_rtaf_serial">เลขครุภัณฑ์</label>
                                                <input type="text" name="inv_rtaf_serial" class="form-control" id="inv_rtaf_serial" placeholder="หมายเลขอ้างอิง" required value="{{ isset($formData['inv_rtaf_serial']) ? $formData['inv_rtaf_serial'] : '' }}">
                                            </div>
                                        </div>
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_serial_number">หมายเลขซีเรียล</label>
                                                <input type="text" name="inv_serial_number" class="form-control" id="inv_serial_number" placeholder="หมายเลขซีเรียล" required value="{{ isset($formData['inv_serial_number']) ? $formData['inv_serial_number'] : '' }}">
                                            </div>
                                        </div>
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_mac_address">MAC Address</label>
                                                <input type="text" name="inv_mac_address" class="form-control" id="inv_mac_address" placeholder="MAC Address"  value="{{ isset($formData['inv_mac_address']) ? $formData['inv_mac_address'] : '' }}">
                                            </div>
                                        </div>
                                        </div>
                                    </fieldset>
                                    <fieldset class="mf-fset" id="fsec-3">
                                        <legend class="mf-fset-title"><i class="fas fa-microchip" aria-hidden="true"></i>สเปกเครื่อง<span class="mf-fset-hint">เฉพาะคอมพิวเตอร์</span></legend>
                                        <div class="mf-fgrid">
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_cpu">CPU</label>
                                                <select name="inv_cpu" class="form-control" id="inv_cpu" required>
                                                    <option value="">เลือก CPU</option>
                                                    <option value="Intel Celeron" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'Intel Celeron' ? 'selected' : '' }}>Intel Celeron</option>
                                                    <option value="Intel Core 2" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'Intel Core 2' ? 'selected' : '' }}>Intel Core 2</option>
                                                    <option value="Intel Core i3" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'Intel Core i3' ? 'selected' : '' }}>Intel Core i3</option>
                                                    <option value="Intel Core i5" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'Intel Core i5' ? 'selected' : '' }}>Intel Core i5</option>
                                                    <option value="Intel Core i7" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'Intel Core i7' ? 'selected' : '' }}>Intel Core i7</option>
                                                    <option value="Intel Core i9" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'Intel Core i9' ? 'selected' : '' }}>Intel Core i9</option>
                                                    <option value="Intel Core2 Duo" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'Intel Core2 Duo' ? 'selected' : '' }}>Intel Core2 Duo</option>
                                                    <option value="Intel Core Quad" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'Intel Core Quad' ? 'selected' : '' }}>Intel Core Quad</option>
                                                    <option value="Intel Pentium D" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'Intel Pentium D' ? 'selected' : '' }}>Intel Pentium D</option>
                                                    <option value="Intel Pentium G" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'Intel Pentium G' ? 'selected' : '' }}>Intel Pentium G</option>
                                                    <option value="Intel Pentium J" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'Intel Pentium J' ? 'selected' : '' }}>Intel Pentium J</option>
                                                    <option value="Intel Pentium R" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'Intel Pentium R' ? 'selected' : '' }}>Intel Pentium R</option>
                                                    <option value="AMD Atlon" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'AMD Atlon' ? 'selected' : '' }}>AMD Atlon</option>
                                                    <option value="AMD E2" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'AMD E2' ? 'selected' : '' }}>AMD E2</option>
                                                    <option value="AMD Ryzen 3" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'AMD Ryzen 3' ? 'selected' : '' }}>AMD Ryzen 3</option>
                                                    <option value="AMD Ryzen 5" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'AMD Ryzen 5' ? 'selected' : '' }}>AMD Ryzen 5</option>
                                                    <option value="AMD Ryzen 7" {{ isset($formData['inv_cpu']) && $formData['inv_cpu'] == 'AMD Ryzen 7' ? 'selected' : '' }}>AMD Ryzen 7</option>
                                                </select>
                                            </div>
                                        </div>
                                            <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_cpu_clock">ความเร็ว CPU (GHz)</label>
                                            <input type="text" name="inv_cpu_clock" class="form-control" id="inv_cpu_clock" placeholder="ความเร็ว CPU" value="{{ isset($formData['inv_cpu_clock']) ? $formData['inv_cpu_clock'] : '' }}" required>
                                        </div>
                                    </div>
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_ram">RAM</label>
                                              <select name="inv_ram" class="form-control" id="inv_ram" required>
                                                    <option value="">ประเภทแรม</option>
                                                        <option value="DDR2" {{ isset($formData['inv_ram']) && $formData['inv_ram'] == 'DDR2' ? 'selected' : '' }}>DDR2</option>
                                                        <option value="DDR3" {{ isset($formData['inv_ram']) && $formData['inv_ram'] == 'DDR3' ? 'selected' : '' }}>DDR3</option>
                                                        <option value="DDR4" {{ isset($formData['inv_ram']) && $formData['inv_ram'] == 'DDR4' ? 'selected' : '' }}>DDR4</option>
                                                        <option value="DDR5" {{ isset($formData['inv_ram']) && $formData['inv_ram'] == 'DDR5' ? 'selected' : '' }}>DDR5</option>
                                                        <option value="DDR6" {{ isset($formData['inv_ram']) && $formData['inv_ram'] == 'DDR6' ? 'selected' : '' }}>DDR6</option>
                                                        <option value="DDR7" {{ isset($formData['inv_ram']) && $formData['inv_ram'] == 'DDR7' ? 'selected' : '' }}>DDR7</option>
                                                        <option value="บริษัท" {{ isset($formData['inv_ram']) && $formData['inv_ram'] == 'บริษัท' ? 'selected' : '' }}>บริษัท</option>
                                                </select>
                                            </div>
                                        </div>
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_ram_speed">ความจุ RAM (GB)</label>
                                               <select name="inv_ram_speed" class="form-control" id="inv_ram_speed" required>
                                                    <option value="">ความจุ RAM (GB)</option>
                                                    <option value="1" {{ isset($formData['inv_ram_speed']) && $formData['inv_ram_speed'] == '1' ? 'selected' : '' }}>1</option>
                                                    <option value="2" {{ isset($formData['inv_ram_speed']) && $formData['inv_ram_speed'] == '2' ? 'selected' : '' }}>2</option>
                                                    <option value="3" {{ isset($formData['inv_ram_speed']) && $formData['inv_ram_speed'] == '3' ? 'selected' : '' }}>3</option>
                                                    <option value="4" {{ isset($formData['inv_ram_speed']) && $formData['inv_ram_speed'] == '4' ? 'selected' : '' }}>4</option>
                                                    <option value="5" {{ isset($formData['inv_ram_speed']) && $formData['inv_ram_speed'] == '5' ? 'selected' : '' }}>5</option>
                                                    <option value="8" {{ isset($formData['inv_ram_speed']) && $formData['inv_ram_speed'] == '8' ? 'selected' : '' }}>8</option>
                                                    <option value="9" {{ isset($formData['inv_ram_speed']) && $formData['inv_ram_speed'] == '9' ? 'selected' : '' }}>9</option>
                                                    <option value="10" {{ isset($formData['inv_ram_speed']) && $formData['inv_ram_speed'] == '10' ? 'selected' : '' }}>10</option>
                                                    <option value="11" {{ isset($formData['inv_ram_speed']) && $formData['inv_ram_speed'] == '11' ? 'selected' : '' }}>11</option>
                                                    <option value="12" {{ isset($formData['inv_ram_speed']) && $formData['inv_ram_speed'] == '12' ? 'selected' : '' }}>12</option>
                                                    <option value="16" {{ isset($formData['inv_ram_speed']) && $formData['inv_ram_speed'] == '16' ? 'selected' : '' }}>16</option>
                                                </select>
                                            </div>
                                        </div>
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_storage_type">ประเภทหน่วยความจำ</label>
                                                <select name="inv_storage_type" class="form-control" id="inv_storage_type" required>
                                                    <option value="">เลือกประเภทหน่วยความจำ</option>
                                                    <option value="HDD" {{ isset($formData['inv_storage_type']) && $formData['inv_storage_type'] == 'HDD' ? 'selected' : '' }}>HDD</option>
                                                    <option value="SSD" {{ isset($formData['inv_storage_type']) && $formData['inv_storage_type'] == 'SSD' ? 'selected' : '' }}>SSD</option>
                                                </select>
                                            </div>
                                        </div>
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_storage_size">ขนาดหน่วยความจำ</label>
                                                <select name="inv_storage_size" class="form-control" id="inv_storage_size" required>
                                                <option value="">เลือกขนาดหน่วยความจำ</option>
                                                <option value="128" {{ isset($formData['inv_storage_size']) && $formData['inv_storage_size'] == '128' ? 'selected' : '' }}>128 GB</option>
                                                <option value="256" {{ isset($formData['inv_storage_size']) && $formData['inv_storage_size'] == '256' ? 'selected' : '' }}>256 GB</option>
                                                <option value="300" {{ isset($formData['inv_storage_size']) && $formData['inv_storage_size'] == '300' ? 'selected' : '' }}>300 GB</option>
                                                <option value="500" {{ isset($formData['inv_storage_size']) && $formData['inv_storage_size'] == '500' ? 'selected' : '' }}>500 GB</option>
                                                <option value="512" {{ isset($formData['inv_storage_size']) && $formData['inv_storage_size'] == '512' ? 'selected' : '' }}>512 GB</option>
                                                <option value="1024" {{ isset($formData['inv_storage_size']) && $formData['inv_storage_size'] == '1024' ? 'selected' : '' }}>1024 GB</option>
                                                    <option value="2048" {{ isset($formData['inv_storage_size']) && $formData['inv_storage_size'] == '2048' ? 'selected' : '' }}>2048 GB</option>
                                            </select>
                                            </div>
                                        </div>
                                        </div>
                                    </fieldset>
                                    <fieldset class="mf-fset" id="fsec-4">
                                        <legend class="mf-fset-title"><i class="fas fa-compact-disc" aria-hidden="true"></i>ซอฟต์แวร์และลิขสิทธิ์<span class="mf-fset-hint">ช่องขวาสุดคือสถานะลิขสิทธิ์</span></legend>
                                        <div class="mf-fgrid is-3">
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_os_type">ระบบปฏิบัติการ</label>
                                                <select name="inv_os_type" class="form-control" id="inv_os_type" required>
                                                     <option value="">เลือกระบบปฏิบัติการ</option>
                                                        <option value="Windows" {{ isset($formData['inv_os_type']) && $formData['inv_os_type'] == 'Windows' ? 'selected' : '' }}>Windows</option>
                                                        <option value="macOS" {{ isset($formData['inv_os_type']) && $formData['inv_os_type'] == 'macOS' ? 'selected' : '' }}>macOS</option>
                                                        <option value="Linux" {{ isset($formData['inv_os_type']) && $formData['inv_os_type'] == 'Linux' ? 'selected' : '' }}>Linux</option>
                                                </select>
                                            </div>
                                        </div>
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_os_version">เวอร์ชัน OS</label>
                                                <select name="inv_os_version" class="form-control" id="inv_os_version" required>
                                                    <option value="">เลือกเวอร์ชัน OS</option>
                                                    <option value="macOS 10.15" {{ isset($formData['inv_os_version']) && $formData['inv_os_version'] == 'macOS 10.15' ? 'selected' : '' }}>macOS 10.15</option>
                                                    <option value="Windows Xp" {{ isset($formData['inv_os_version']) && $formData['inv_os_version'] == 'Windows Xp' ? 'selected' : '' }}>Windows Xp</option>
                                                    <option value="Windows 7 32 bit" {{ isset($formData['inv_os_version']) && $formData['inv_os_version'] == 'Windows 7 32 bit' ? 'selected' : '' }}>Windows 7 32 bit</option>
                                                    <option value="Windows 7 64 bit" {{ isset($formData['inv_os_version']) && $formData['inv_os_version'] == 'Windows 7 64 bit' ? 'selected' : '' }}>Windows 7 64 bit</option>
                                                    <option value="Windows 8 32 bit" {{ isset($formData['inv_os_version']) && $formData['inv_os_version'] == 'Windows 8 32 bit' ? 'selected' : '' }}>Windows 8 32 bit</option>
                                                    <option value="Windows 8 64 bit" {{ isset($formData['inv_os_version']) && $formData['inv_os_version'] == 'Windows 8 64 bit' ? 'selected' : '' }}>Windows 8 64 bit</option>
                                                    <option value="Windows 10 32 bit" {{ isset($formData['inv_os_version']) && $formData['inv_os_version'] == 'Windows 10 32 bit' ? 'selected' : '' }}>Windows 10 32 bit</option>
                                                    <option value="Windows 10 64 bit" {{ isset($formData['inv_os_version']) && $formData['inv_os_version'] == 'Windows 10 64 bit' ? 'selected' : '' }}>Windows 10 64 bit</option>
                                                    <option value="Windows 11" {{ isset($formData['inv_os_version']) && $formData['inv_os_version'] == 'Windows 11' ? 'selected' : '' }}>Windows 11</option>
                                                </select>
                                            </div>
                                        </div>
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_os_copyright">ลิขสิทธิ์ OS</label>
                                                <select name="inv_os_copyright" class="form-control" id="inv_os_copyright" >
                                                    <option value="1">มี</option>
                                                    <option value="0">ไม่มี</option>
                                                </select>
                                            </div>
                                        </div>
                                            <div class="col-md-6 mf-span-2">
                                            <div class="form-group">
                                                <label for="inv_msoffice_version">เวอร์ชัน MS Office</label>
                                                <select name="inv_msoffice_version" class="form-control" id="inv_msoffice_version" required>
                                                    <option value="">เลือกเวอร์ชัน MS Office</option>
                                                    <option value="MS-Office 2007" {{ isset($formData['inv_msoffice_version']) && $formData['inv_msoffice_version'] == 'MS-Office 2007' ? 'selected' : '' }}>MS-Office 2007</option>
                                                    <option value="MS-Office 2010" {{ isset($formData['inv_msoffice_version']) && $formData['inv_msoffice_version'] == 'MS-Office 2010' ? 'selected' : '' }}>MS-Office 2010</option>
                                                    <option value="MS-Office 2011" {{ isset($formData['inv_msoffice_version']) && $formData['inv_msoffice_version'] == 'MS-Office 2011' ? 'selected' : '' }}>MS-Office 2011</option>
                                                    <option value="MS-Office 2013" {{ isset($formData['inv_msoffice_version']) && $formData['inv_msoffice_version'] == 'MS-Office 2013' ? 'selected' : '' }}>MS-Office 2013</option>
                                                    <option value="MS-Office 2013-2019" {{ isset($formData['inv_msoffice_version']) && $formData['inv_msoffice_version'] == 'MS-Office 2013-2019' ? 'selected' : '' }}>MS-Office 2013-2019</option>
                                                    <option value="MS-Office 2016" {{ isset($formData['inv_msoffice_version']) && $formData['inv_msoffice_version'] == 'MS-Office 2016' ? 'selected' : '' }}>MS-Office 2016</option>
                                                    <option value="MS-Office 2019" {{ isset($formData['inv_msoffice_version']) && $formData['inv_msoffice_version'] == 'MS-Office 2019' ? 'selected' : '' }}>MS-Office 2019</option>
                                                    <option value="MS-Office 2021" {{ isset($formData['inv_msoffice_version']) && $formData['inv_msoffice_version'] == 'MS-Office 2021' ? 'selected' : '' }}>MS-Office 2021</option>
                                                    <option value="MS-Office 365" {{ isset($formData['inv_msoffice_version']) && $formData['inv_msoffice_version'] == 'MS-Office 365' ? 'selected' : '' }}>MS-Office 365</option>
                                                </select>
                                            </div>
                                        </div>
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_msoffice_copyright">ลิขสิทธิ์ MS Office</label>
                                                <select name="inv_msoffice_copyright" class="form-control" id="inv_msoffice_copyright" >
                                                    <option value="1">มี</option>
                                                    <option value="0">ไม่มี</option>
                                                </select>
                                            </div>
                                        </div>
                                            <div class="col-md-6 mf-span-2">
                                            <div class="form-group">
                                                <label for="inv_antivirus">โปรแกรมป้องกันไวรัส</label>
                                                <select name="inv_antivirus" class="form-control" id="inv_antivirus" required>
                                                    <option value="">เลือกโปรแกรมป้องกันไวรัส</option>
                                                    <option value="Deep instinct" {{ isset($formData['inv_antivirus']) && $formData['inv_antivirus'] == 'Deep instinct' ? 'selected' : '' }}>Deep instinct</option>
                                                    <option value="ESET" {{ isset($formData['inv_antivirus']) && $formData['inv_antivirus'] == 'ESET' ? 'selected' : '' }}>ESET</option>
                                                    <option value="Eset NOD" {{ isset($formData['inv_antivirus']) && $formData['inv_antivirus'] == 'Eset NOD' ? 'selected' : '' }}>Eset NOD</option>
                                                    <option value="NOD 32" {{ isset($formData['inv_antivirus']) && $formData['inv_antivirus'] == 'NOD 32' ? 'selected' : '' }}>NOD 32</option>
                                                    <option value="McAfee" {{ isset($formData['inv_antivirus']) && $formData['inv_antivirus'] == 'McAfee' ? 'selected' : '' }}>McAfee</option>
                                                    <option value="Panda" {{ isset($formData['inv_antivirus']) && $formData['inv_antivirus'] == 'Panda' ? 'selected' : '' }}>Panda</option>
                                                    <option value="Trellix" {{ isset($formData['inv_antivirus']) && $formData['inv_antivirus'] == 'Trellix' ? 'selected' : '' }}>Trellix</option>
                                                    <option value="Trend Micro" {{ isset($formData['inv_antivirus']) && $formData['inv_antivirus'] == 'Trend Micro' ? 'selected' : '' }}>Trend Micro</option>
                                                    <option value="Windows Security" {{ isset($formData['inv_antivirus']) && $formData['inv_antivirus'] == 'Windows Security' ? 'selected' : '' }}>Windows Security</option>
                                                    <option value="Microsoft Security" {{ isset($formData['inv_antivirus']) && $formData['inv_antivirus'] == 'Microsoft Security' ? 'selected' : '' }}>Microsoft Security</option>
                                                </select>
                                            </div>
                                        </div>
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_antivirus_copyright">ลิขสิทธิ์โปรแกรมป้องกันไวรัส</label>
                                                <select name="inv_antivirus_copyright" class="form-control" id="inv_antivirus_copyright">
                                                    <option value="1" {{ isset($formData['inv_antivirus_copyright']) && $formData['inv_antivirus_copyright'] == '1' ? 'selected' : '' }}>มี</option>
                                                    <option value="0" {{ isset($formData['inv_antivirus_copyright']) && $formData['inv_antivirus_copyright'] == '0' ? 'selected' : '' }}>ไม่มี</option>
                                                </select>
                                            </div>
                                        </div>
                                        </div>
                                    </fieldset>
                                    <fieldset class="mf-fset" id="fsec-5">
                                        <legend class="mf-fset-title"><i class="fas fa-network-wired" aria-hidden="true"></i>การใช้งาน</legend>
                                        <div class="mf-fgrid">
                                            @include('inventorys._survey_fields', ['selectedNetwork' => old('inv_network', $formData['inv_network'] ?? ''), 'selectedUsage' => old('inv_usage_type', $formData['inv_usage_type'] ?? '')])
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_setup_year">วันที่ติดตั้ง (ปี พ.ศ.)</label>
                                                <input type="text" name="inv_setup_year" class="form-control @error('inv_setup_year') is-invalid @enderror" id="inv_setup_year" inputmode="numeric" maxlength="10" placeholder="วว/ดด/ปปปป เช่น 15/03/2567" value="{{ old('inv_setup_year', isset($formData['inv_setup_year']) ? dateToBeInput($formData['inv_setup_year']) : '') }}">
                                                @error('inv_setup_year')<small class="text-danger">{{ $message }}</small>@enderror

                                            </div>
                                        </div>
                                        </div>
                                    </fieldset>
                                    <fieldset class="mf-fset" id="fsec-6">
                                        <legend class="mf-fset-title"><i class="fas fa-image" aria-hidden="true"></i>รายละเอียดและรูปภาพ</legend>
                                        <div class="mf-fgrid">
                                            <div class="col-md-6 mf-span-2">
                                            <div class="form-group">
                                                <label for="inv_detail">รายละเอียดเพิ่มเติม</label>
                                                <textarea name="inv_detail" class="form-control" id="inv_detail" placeholder="รายละเอียด" >{{ isset($formData['inv_detail']) ? $formData['inv_detail'] : '' }}</textarea>
                                            </div>
                                        </div>
                                            <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="inv_picture">รูปภาพ</label>
                                                <div class="input-group">
                                                  <div class="custom-file">
                                                    <input type="file" class="custom-file-input" id="inv_picture" name="inv_picture">
                                                    <label class="custom-file-label" for="inv_picture">เลือกไฟล์</label>
                                                  </div>
                                                </div>
                                            </div>
                                        </div>
                                        </div>
                                    </fieldset>
                                </div>
                        </div>
                    </div>
                </div>
            </section>


            <!--person part-->
                            <section class="content">
                                <div class="container-fluid">
                                    <div class="row">
                                        <!-- left column -->
                                        <div class="col-md-12">
                                            <!-- jquery validation -->
                                            <div class="card card-primary" id="fsec-7">
                                                <div class="card-header mf-sec-head">
                                                    <h3 class="card-title"><span class="mf-sec-ic" aria-hidden="true"><i class="fas fa-user-check"></i></span>ข้อมูลผู้ถือครอง</h3>
                                                    <span class="mf-sec-hint">ผู้ใช้เครื่องและหน่วยที่ถือครอง</span>
                                                </div>
                                                <!-- /.card-header -->
                                                <!-- form start -->
                                                <div class="card-body mf-form-grid">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label for="rec_prefix">คำนำหน้า</label>
                                                                <select name="rec_prefix" class="form-control" id="rec_prefix">
                                                                    <option value="" >-- เลือกคำนำหน้า --</option>
                                                                    @foreach($prefixs as $prefix)
                                                                    <option value="{{ $prefix->id }}" {{ isset($formData['rec_prefix']) && $formData['rec_prefix'] == $prefix->id ? 'selected' : '' }}>
                                                                        {{ $prefix->prefix_short }}
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>


                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label for="rec_fname">ชื่อ</label>
                                                                <input type="text" name="rec_fname" class="form-control" id="rec_fname" value="{{ old('rec_fname') }}" placeholder="ชื่อ">
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label for="rec_lname">นามสกุล</label>
                                                                <input type="text" name="rec_lname" class="form-control" id="rec_lname" value="{{ old('rec_lname') }}" placeholder="นามสกุล">
                                                            </div>
                                                        </div>
                                                    </div>


                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label for="rec_personal_tel">เบอร์โทรติดต่อ</label>
                                                                <input type="text" name="rec_personal_tel" class="form-control" id="rec_personal_tel" value="{{ old('rec_personal_tel') }}"
                                                                       placeholder="เช่น 081-234-5678" maxlength="100">
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label for="rec_org_tel">เบอร์โทรหน่วย</label>
                                                                <input type="text" name="rec_org_tel" class="form-control" id="rec_org_tel" value="{{ old('rec_org_tel') }}"
                                                                       placeholder="เช่น 02-534-1234 ต่อ 123" maxlength="100">
                                                            </div>
                                                        </div>
                                                    </div>


                                                    {{-- ============================================================
                                                         ORIGINAL CODE (เก็บไว้สำหรับ rollback - text + autocomplete)
                                                         ============================================================
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <label for="department2" class="form-label">หน่วย/สังกัด</label>
                                                            <input type="text" class="form-control" id="department2" name="rec_address" value=" " placeholder="พิมพ์ชื่อหน่วยของท่าน" autocomplete="off" >
                                                            <div id="departmentList2"></div>
                                                            <input type="hidden" id="department_id2" name="rec_organize" value="1" required>
                                                        </div>
                                                    </div>
                                                    ============================================================ --}}

                                                    {{-- NEW: Dropdown (Select2) filtered by user roles --}}
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <div class="form-group">
                                                                <label for="department2" class="form-label">
                                                                    หน่วยผู้ใช้
                                                                </label>
                                                                @if($myDepartments->count() > 0)
                                                                    <select class="form-control select2-dept" id="department2" name="rec_organize" style="width: 100%;" required>
                                                                        <option value="">-- เลือกหน่วยผู้ใช้ --</option>
                                                                        @foreach($myDepartments as $dep)
                                                                            @php
                                                                                $parts = array_filter([$dep->short_name, $dep->gong, $dep->panag, $dep->fay], fn($v) => !empty(trim((string)$v)));
                                                                                $label = implode(' → ', $parts);
                                                                                $addressText = implode(' -> ', $parts);
                                                                            @endphp
                                                                            <option value="{{ $dep->id }}" data-address="{{ $addressText }}">{{ $label }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                    <input type="hidden" id="rec_address_hidden" name="rec_address" value="">
                                                                    <small class="form-text text-muted mt-1">
                                                                        <i class="fas fa-info-circle"></i>
                                                                        แสดงเฉพาะหน่วยที่ท่านมีสิทธิ์ ({{ $myDepartments->count() }} รายการ)
                                                                    </small>
                                                                @else
                                                                    <div class="alert alert-warning mb-0" role="alert">
                                                                        <i class="fas fa-exclamation-triangle"></i>
                                                                        ท่านไม่มีสิทธิ์ในการเพิ่มสินทรัพย์ให้กับหน่วยใดๆ กรุณาติดต่อผู้ดูแลระบบ
                                                                    </div>
                                                                    <input type="hidden" name="rec_organize" value="">
                                                                    <input type="hidden" name="rec_address" value="">
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </section>
                                <!--save-->
                                <div class="container-fluid">
                                    <div class="col-md-12">
                                        <div class="card mf-form-actions is-end">
                                            <div class="card-body">
                                                <button type="button" class="btn btn-default" onclick="clearFields()"><i class="fas fa-eraser mr-1"></i> ล้างฟอร์ม</button>
                                                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> บันทึก</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>


                </div>
            </div>
            <!-- /.content -->
        </div>
        <!-- /.content-wrapper -->
    </form>
@endsection

@section('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
function clearFields() {
    // Clear text inputs
    var inputs = document.querySelectorAll('#myForm input[type="text"]');
    inputs.forEach(function(input) {
        input.value = '';
    });

    // Clear select elements
    var selects = document.querySelectorAll('#myForm select');
    selects.forEach(function(select) {
        select.selectedIndex = 0; // Select the first option
    });

    // Clear textareas
    var textareas = document.querySelectorAll('#myForm textarea');
    textareas.forEach(function(textarea) {
        textarea.value = '';
    });

        $('#inv_ram').prop('disabled', false);
        $('#inv_mac_address').prop('disabled', false);
        $('#inv_ram_speed').prop('disabled', false);
        $('#inv_storage_type').prop('disabled', false);
        $('#inv_storage_size').prop('disabled', false);
        $('#inv_cpu').prop('disabled', false);
        $('#inv_cpu_clock').prop('disabled', false);
        $('#inv_os_type').prop('disabled', false);
        $('#inv_os_version').prop('disabled', false);
        $('#inv_os_copyright').prop('disabled', false);
        $('#inv_msoffice_version').prop('disabled', false);
        $('#inv_msoffice_copyright').prop('disabled', false);
        $('#inv_antivirus').prop('disabled', false);
        $('#inv_antivirus_copyright').prop('disabled', false);
}

    $(document).ready(function() {
        // Function to update the disabled state of the inv_author field
        function updateAuthorField() {
            // Get the selected value of the inv_type field
            var selectedValue = $('#inv_type').val();
            // ปิดช่องสเปกคอมพิวเตอร์เมื่อประเภทไม่ใช่คอมพิวเตอร์ (อ่านจาก data-computer แทนการเช็ก id ตายตัว)
            var isNonComputer = selectedValue !== '' && String($('#inv_type option:selected').data('computer')) === '0';
            if (isNonComputer) {
                $('#inv_ram').prop('disabled', true);
                $('#inv_mac_address').prop('disabled', true);
                $('#inv_ram_speed').prop('disabled', true);
                $('#inv_storage_type').prop('disabled', true);
                $('#inv_storage_size').prop('disabled', true);
                $('#inv_cpu').prop('disabled', true);
                $('#inv_cpu_clock').prop('disabled', true);
                $('#inv_os_type').prop('disabled', true);
                $('#inv_os_version').prop('disabled', true);
                $('#inv_os_copyright').prop('disabled', true);
                $('#inv_msoffice_version').prop('disabled', true);
                $('#inv_msoffice_copyright').prop('disabled', true);
                $('#inv_antivirus').prop('disabled', true);
                $('#inv_antivirus_copyright').prop('disabled', true);
            }
            else {
                $('#inv_ram').prop('disabled', false);
                $('#inv_mac_address').prop('disabled', false);
                $('#inv_ram_speed').prop('disabled', false);
                $('#inv_storage_type').prop('disabled', false);
                $('#inv_storage_size').prop('disabled', false);
                $('#inv_cpu').prop('disabled', false);
                $('#inv_cpu_clock').prop('disabled', false);
                $('#inv_os_type').prop('disabled', false);
                $('#inv_os_version').prop('disabled', false);
                $('#inv_os_copyright').prop('disabled', false);
                $('#inv_msoffice_version').prop('disabled', false);
                $('#inv_msoffice_copyright').prop('disabled', false);
                $('#inv_antivirus').prop('disabled', false);
                $('#inv_antivirus_copyright').prop('disabled', false);
            }
        }

        // Add an event listener to the inv_type select field
        $('#inv_type').change(updateAuthorField);

        // Call the function initially to set the correct state based on the default value
        updateAuthorField();
    });

</script>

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

<script type="text/javascript">
    $(document).ready(function() {
        function setupAutocomplete(inputSelector, listSelector, hiddenInputSelector) {
            $(inputSelector).on('keyup', function() {
                var query = $(this).val();
                if (query != '') {
                    $.ajax({
                        url: '{{ route('departments.search', [], false) }}',
                        method: "GET",
                        data: { query: query },
                        success: function(data) {
                            $(listSelector).fadeIn();
                            var html = '<ul class="dropdown-menu" style="display:block; position:relative">';
                            $.each(data, function(index, department) {
                                var displayText = department.gong ? department.gong : '';
                                displayText += department.panag ? ' -> ' + department.panag : '';
                                displayText += department.fay ? ' -> ' + department.fay : '';

                                html += '<li data-id="' + department.id + '">' + displayText + '</li>';
                            });
                            html += '</ul>';
                            $(listSelector).html(html);
                        }
                    });
                } else {
                    $(listSelector).fadeOut();
                }
            });

            $(document).on('click', listSelector + ' li', function() {
                var departmentId = $(this).data('id') || '1';
                var departmentText = $(this).text();

                // ใส่ชื่อหน่วยงานที่เลือกในช่อง input


                $(inputSelector).val(departmentText);

                // เก็บค่า department_id ใน hidden input
                $(hiddenInputSelector).val(departmentId);

                $(listSelector).fadeOut();
            });
        }

        // เรียกใช้ฟังก์ชันสำหรับ input แต่ละช่อง
        //setupAutocomplete('#department1', '#departmentList1', '#department_id1');
        // ปิดการใช้งานเมื่อเปลี่ยนเป็น dropdown แล้ว (เก็บไว้สำหรับ rollback)
        // setupAutocomplete('#department2', '#departmentList2', '#department_id2');
    });
</script>

{{-- Select2 init for หน่วย/สังกัด dropdown --}}
<script src="{{ asset('adminlte/plugins/select2/js/select2.full.min.js') }}"></script>
<script>
    $(document).ready(function () {
        $('.select2-dept').select2({
            theme: 'bootstrap4',
            placeholder: '-- เลือกหน่วยผู้ใช้ --',
            allowClear: true,
            language: {
                noResults: function () { return 'ไม่พบหน่วยที่ค้นหา'; },
                searching: function () { return 'กำลังค้นหา...'; },
                inputTooShort: function () { return 'พิมพ์เพื่อค้นหา...'; }
            },
            width: '100%'
        });

        // sync rec_address (text ของหน่วยที่เลือก) ไปยัง hidden input
        $('#department2').on('change', function () {
            var selected = $(this).find(':selected');
            var addressText = selected.data('address') || '';
            $('#rec_address_hidden').val(addressText);
        });

        // auto-select ถ้ามีรายการเดียว
        var $dept = $('#department2');
        if ($dept.length) {
            var realOptions = $dept.find('option').filter(function () { return $(this).val() !== ''; });
            if (realOptions.length === 1) {
                $dept.val(realOptions.val()).trigger('change');
            }
        }
    });
</script>

@endsection
