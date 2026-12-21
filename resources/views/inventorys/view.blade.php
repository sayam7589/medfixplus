@extends('layouts.adminlte')

@section('style')
    <!-- Style (Page) -->
@endsection

@section('title', 'ข้อมูลสินทรัพย์')

@section('content')
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <x-page-hero :back="'/inventorys_index'" icon="desktop" :compact="true">
            <x-slot:title>ดูบัญชีสินทรัพย์</x-slot:title>
            <x-slot:crumbs>
                <li class="breadcrumb-item"><a href="/dashboard">แดชบอร์ด</a></li>
                <li class="breadcrumb-item active">ดูบัญชีสินทรัพย์</li>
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
                                <h3 class="card-title">ข้อมูลสินทรัพย์</h3>
                            </div>
                            <!-- /.card-header -->
                            <!-- form start -->
                            <div class="card-body">
                                {{-- 2.15.15: ชื่อเครื่อง + หน่วย + ผู้ถือครอง (เดิมหน้านี้ไม่แสดง) · ลิขสิทธิ์/สถานะแสดงเป็นคำ ไม่ใช่เลข 1/0 --}}
                                @php
                                    $yesNo = fn ($v) => $v === null || $v === '' ? 'ไม่ระบุ' : ((string) $v === '1' ? 'มี' : 'ไม่มี');
                                    $holder = trim(($extra?->prefix?->prefix_short ?? '') . ($extra?->rec_fname ?? '') . ' ' . ($extra?->rec_lname ?? ''));
                                    $unit = $extra?->department ? trim($extra->department->gong . ' ' . $extra->department->panag) : null;
                                @endphp
                                <div class="row" id="mfInvWho">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>ชื่อเครื่อง</label>
                                            <p>{{ $extra?->inv_name ?: 'ไม่ระบุ' }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>หน่วยผู้ใช้</label>
                                            <p>{{ $unit ?: 'ไม่ระบุ' }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>ผู้ถือครอง</label>
                                            <p>{{ $holder !== '' ? $holder : 'ไม่ระบุ' }}
                                                @if ($extra?->rec_org_tel || $extra?->rec_personal_tel)
                                                    <br><small class="text-muted">
                                                        @if ($extra->rec_org_tel)โทร {{ $extra->rec_org_tel }}@endif
                                                        @if ($extra->rec_org_tel && $extra->rec_personal_tel) · @endif
                                                        @if ($extra->rec_personal_tel)มือถือ {{ $extra->rec_personal_tel }}@endif
                                                    </small>
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="project_id">โครงการ</label>
                                            <p>{{ $inventory->project_name ?? $inventory->project_id }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_type">ประเภท</label>
                                            <p>{{ $extra?->type_label ?: ($inventory->type_name ?? $inventory->inv_type) }}</p>
                                            @if ($extra?->type?->type_group)<small class="text-muted">{{ $extra->type->groupLabel() }}</small>@endif
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_brand">ยี่ห้อ</label>
                                            <p>{{ $inventory->brand_name ?? $inventory->inv_brand }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_model">รุ่น</label>
                                            <p>{{ $inventory->inv_model }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_detail">รายละเอียด</label>
                                            <p>{{ $inventory->inv_detail }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_rtaf_serial">หมายเลขอ้างอิง</label>
                                            <p>{{ $inventory->inv_rtaf_serial }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_serial_number">หมายเลขซีเรียล</label>
                                            <p>{{ $inventory->inv_serial_number }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_mac_address">MAC Address</label>
                                            <p>{{ $inventory->inv_mac_address }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>เครือข่ายที่ใช้</label>
                                            <p>{{ $extra?->inv_network ?: '-' }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>ประเภทการใช้งาน</label>
                                            <p>{{ $extra?->inv_usage_type ?: '-' }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_cpu">CPU</label>
                                            <p>{{ $inventory->inv_cpu }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_ram">RAM</label>
                                            <p>{{ $inventory->inv_ram }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_ram_speed">ความจุ RAM (GB)</label>
                                            <p>{{ $inventory->inv_ram_speed }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_storage_type">ประเภทหน่วยความจำ</label>
                                            <p>{{ $inventory->inv_storage_type }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_storage_size">ขนาดหน่วยความจำ</label>
                                            <p>{{ $inventory->inv_storage_size }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_os_type">ระบบปฏิบัติการ</label>
                                            <p>{{ $inventory->inv_os_type }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_os_version">เวอร์ชัน OS</label>
                                            <p>{{ $inventory->inv_os_version }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_os_copyright">ลิขสิทธิ์ OS</label>
                                            <p>{{ $yesNo($inventory->inv_os_copyright) }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_msoffice_version">เวอร์ชัน MS Office</label>
                                            <p>{{ $inventory->inv_msoffice_version }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_msoffice_copyright">ลิขสิทธิ์ MS Office</label>
                                            <p>{{ $yesNo($inventory->inv_msoffice_copyright) }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_antivirus">โปรแกรมป้องกันไวรัส</label>
                                            <p>{{ $inventory->inv_antivirus }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_antivirus_copyright">ลิขสิทธิ์โปรแกรมป้องกันไวรัส</label>
                                            <p>{{ $yesNo($inventory->inv_antivirus_copyright) }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_setup_year">วันที่ติดตั้ง</label>
                                            <p>{{ thaiDateBE($inventory->inv_setup_year) }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_status">สถานะ</label>
                                            <p>{{ $inventory->inv_status === null || $inventory->inv_status === '' ? 'ไม่ระบุ' : ((string) $inventory->inv_status === '1' ? 'ใช้งาน' : 'ไม่ใช้งาน') }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="inv_picture">รูปภาพ</label>
                                            @if ($inventory->inv_picture)
                                                <img src="{{ asset('storage/' . $inventory->inv_picture) }}" class="img-fluid" alt="รูปภาพสินทรัพย์">
                                            @else
                                                <p class="text-muted">ไม่มีรูปภาพ</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- /.card-body -->
                            <div class="card-footer">
                                <!-- Button trigger modal -->
                                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#qrCodeModal">
                                    QR Code
                                </button>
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

    <!-- Modal -->
    <div class="modal fade" id="qrCodeModal" tabindex="-1" role="dialog" aria-labelledby="qrCodeModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="qrCodeModalLabel">QR Code</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body text-center">
                    <div id="qrcode"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">ปิด</button>
                    <button type="button" class="btn btn-primary" onclick="printQRCode()"><i class="fas fa-print mr-1"></i> พิมพ์</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        function generateQRCode() {
            const qrcodeContainer = document.getElementById('qrcode');
            qrcodeContainer.innerHTML = '';
            new QRCode(qrcodeContainer, {
                // QR ชี้ไปหน้าประวัติครุภัณฑ์ (หน้าเดียวกับ QR ที่พิมพ์ติดเครื่อง) ไม่ใช่หน้าของ admin
                text: "{{ route('inventory', $inventory->id) }}",
                width: 200,
                height: 200,
            });
        }

        function printQRCode() {
            const printWindow = window.open('', '_blank');
            const qrCodeHtml = document.getElementById('qrcode').innerHTML;
            printWindow.document.write('<html><head><title>Print QR Code</title></head><body>' + qrCodeHtml + '</body></html>');
            printWindow.document.close();
            // 2.12.1: ปิดแท็บพิมพ์เองหลังพิมพ์/ยกเลิก ไม่ให้แท็บว่างค้างผูกกับหน้านี้
            printWindow.onafterprint = function () { printWindow.close(); };
            printWindow.focus();
            printWindow.print();
        }

        // Generate QR code when the modal is shown
        $('#qrCodeModal').on('show.bs.modal', generateQRCode);
    </script>
@endsection