@extends('layouts.adminlte')

@section('title', 'แจ้งซ่อม')

@section('content')
<div class="content-wrapper">
    <x-page-hero icon="tools" :compact="true" subtitle="บันทึกอาการเสียของสินทรัพย์เพื่อส่งเป็นงานซ่อม">
        <x-slot:title>แจ้งซ่อม</x-slot:title>
        <x-slot:crumbs>
            <li class="breadcrumb-item"><a href="/dashboard">แดชบอร์ด</a></li>
            <li class="breadcrumb-item active">แจ้งซ่อม</li>
        </x-slot:crumbs>
    </x-page-hero>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title"><span class="mf-sec-ic" aria-hidden="true"><i class="fas fa-tools"></i></span>สร้างรายการแจ้งซ่อม</h3>
                </div>
                {{-- ฟอร์มเดิม: POST ไป medfix.store (หน้านี้เป็น stub — แจ้งซ่อมหลักทำผ่านหน้าสแกน QR) --}}
                <form action="{{ route('medfix.store') }}" method="POST">
                    @csrf
                    <div class="card-body">
                        <p class="text-muted mb-0">
                            <i class="fas fa-info-circle mr-1"></i>
                            การแจ้งซ่อมโดยทั่วไปทำได้โดยสแกน QR Code ที่ติดอยู่กับเครื่อง
                        </p>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> บันทึก</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
    <!-- /.content -->
</div>
@endsection
