@extends('layouts.adminlte')

@section('title', 'ผังเครือข่าย')

@section('content')
    @php
        $depLabel = fn ($d) => $d ? trim(collect([$d->gong, $d->fay, $d->panag])->filter()->implode(' / ') . ($d->short_name ? " ({$d->short_name})" : '')) : '(ไม่พบหน่วย)';
    @endphp
    <div class="content-wrapper">
        <x-page-hero art="network" subtitle="ไฟล์ผังเครือข่ายของแต่ละหน่วย ทั้งรูปภาพและ PDF">
            <x-slot:title>ผังเครือข่าย</x-slot:title>
            <x-slot:crumbs>
                <li class="breadcrumb-item"><a href="/dashboard">แดชบอร์ด</a></li>
                <li class="breadcrumb-item active">ผังเครือข่าย</li>
            </x-slot:crumbs>
        </x-page-hero>

        <section class="content">
            {{-- 2.11.0: การ์ดสรุปจากข้อมูลจริง --}}
            <div class="container-fluid">
                <div class="row mf-kpi-row">
                    <x-stat label="ผังทั้งหมด" :value="$diagramStats['total']" icon="project-diagram" tone="primary" />
                    <x-stat label="หน่วยที่มีผัง" :value="$diagramStats['units']" icon="building" tone="success" />
                    <x-stat label="ไฟล์ PDF / รูปภาพ" :value="number_format($diagramStats['pdf']) . ' / ' . number_format($diagramStats['images'])" icon="file-alt" tone="info" class="is-text" />
                    <x-stat label="อัปเดตล่าสุด" :value="$diagramStats['latest'] ? thaiDateBE($diagramStats['latest']) : '-'" icon="clock" tone="muted" class="is-text" />
                </div>
            </div>
            <div class="container-fluid">
                <div class="mb-3">
                    <a href="{{ route('network_diagrams.create') }}" class="btn btn-primary"><i class="fas fa-plus mr-1"></i> เพิ่มผังเครือข่าย</a>
                    <small class="text-muted ml-2">
                        @role('superadmin') แสดงทุกหน่วย @else แสดงเฉพาะหน่วยของคุณ @endrole · ไฟล์ JPG / PNG / PDF
                    </small>
                </div>

                <div class="card">
                    <div class="card-body table-responsive p-0">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th style="width:120px">ผัง</th>
                                    <th>หน่วยงาน</th>
                                    <th>หมายเหตุ</th>
                                    <th>ผู้อัปโหลด</th>
                                    <th>แก้ไขล่าสุด</th>
                                    <th style="width:260px">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($diagrams as $d)
                                    <tr>
                                        <td>
                                            <a href="{{ route('network_diagrams.file', $d->id) }}" target="_blank" rel="noopener" title="เปิดดู {{ $d->original_name }}">
                                                @if ($d->isImage())
                                                    <img src="{{ route('network_diagrams.file', $d->id) }}" alt="ผังเครือข่าย {{ $depLabel($d->department) }}"
                                                         loading="lazy" class="img-thumbnail" style="max-height:72px;max-width:110px;object-fit:contain">
                                                @else
                                                    <span class="d-inline-flex align-items-center"><i class="far fa-file-pdf fa-2x text-danger mr-1"></i> PDF</span>
                                                @endif
                                            </a>
                                        </td>
                                        <td>{{ $depLabel($d->department) }}</td>
                                        <td class="text-muted">{{ $d->note }}</td>
                                        <td>{{ $d->uploader ? trim($d->uploader->rank . ' ' . $d->uploader->fname) : '-' }}</td>
                                        <td>{{ $d->updated_at?->format('d/m/') }}{{ $d->updated_at ? $d->updated_at->year + 543 : '' }}</td>
                                        <td>
                                            <a href="{{ route('network_diagrams.file', [$d->id, 'download' => 1]) }}" class="mf-ibtn" title="ดาวน์โหลด" aria-label="ดาวน์โหลด"><i class="fas fa-download" aria-hidden="true"></i></a>
                                            <a href="{{ route('network_diagrams.edit', $d->id) }}" class="mf-ibtn" title="แก้ไข" aria-label="แก้ไข"><i class="far fa-edit" aria-hidden="true"></i></a>
                                            <a href="{{ route('network_diagrams.destroy', $d->id) }}" class="mf-ibtn is-danger" data-confirm-delete="true" title="ลบ" aria-label="ลบ"><i class="far fa-trash-alt" aria-hidden="true"></i></a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">ยังไม่มีผังเครือข่าย</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
