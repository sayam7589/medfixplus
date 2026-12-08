@extends('layouts.qrcode')

@section('title', 'พิมพ์ QR Code หลายรายการ')

@section('content')
<div class="row justify-content-center  mb-2">
    @foreach($inventories as $inventory)
    <div class="card-container col-md-10"">
        <div class="qr-card">
            <div class ="card-title">
                <h4>MEDFIX+</h4>
                <h4>แจ้งซ่อม · ลงทะเบียนผู้ใช้เครื่อง</h4>
            </div>
            <div class="qr-code">
                {!! $qrcodes[$inventory->id] !!}
            </div>
            <div class="info">
                <p><strong>MAC Address:</strong> {{ $inventory->inv_mac_address ?? 'ไม่พบข้อมูล' }}</p>
                <p><strong>เลขครุภัณฑ์:</strong> {{ $inventory->inv_rtaf_serial  ?? 'ไม่พบข้อมูล'}}</p>
                <p><strong>โครงการ:</strong> {{ $inventory->project->project_name  ?? 'ไม่พบข้อมูล'}}</p>
                <p><strong>วันที่ติดตั้ง:</strong> {{ thaiDateBE($inventory->inv_setup_year, 'ไม่พบข้อมูล') }}</p>
                <p><strong>นททสส.พอ.(โทร 20008)</strong></p>
            </div>
        </div>
    </div>
        @endforeach
</div>
@endsection
