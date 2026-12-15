@extends('layouts.adminlte')

{{-- 2.12.6: หน้านี้แสดงข้อผิดพลาดในฟอร์มเอง ไม่ต้องขึ้นป๊อปอัปซ้ำ --}}
@section('inline-errors', '1')

@section('title', $diagram ? 'แก้ไขผังเครือข่าย' : 'เพิ่มผังเครือข่าย')

@php
    $deptLabel = fn ($d) => trim(collect([$d->gong, $d->fay, $d->panag])->filter()->implode(' / ') . ($d->short_name ? " ({$d->short_name})" : ''));
    // 2.14.1: admin ที่ผูกหน่วยเดียวไม่ต้องเลือก — แสดงหน่วยของบัญชี (ตอนแก้ไขแสดงหน่วยของผัง)
    $fixedDept = $diagram ? ($departments->firstWhere('id', $diagram->department_id) ?? $diagram->department) : $departments->first();
    $currentIsImage = $diagram && $diagram->isImage();
@endphp

@section('content')
    <div class="content-wrapper">
        <x-page-hero :back="route('network_diagrams.index', [], false)" icon="project-diagram" :compact="true" subtitle="อัปโหลดผังเป็นรูปภาพ (JPG/PNG) หรือ PDF">
            <x-slot:title>{{ $diagram ? 'แก้ไขผังเครือข่าย' : 'เพิ่มผังเครือข่าย' }}</x-slot:title>
            <x-slot:crumbs>
                <li class="breadcrumb-item"><a href="{{ route('network_diagrams.index') }}">ผังเครือข่าย</a></li>
                <li class="breadcrumb-item active">{{ $diagram ? 'แก้ไข' : 'เพิ่ม' }}</li>
            </x-slot:crumbs>
        </x-page-hero>

        <style>
            .nd-form .nd-unit { display: flex; align-items: center; gap: .75rem; padding: .75rem 1rem; border: 1px solid var(--mf-border, #e6ebf1); border-radius: var(--mf-radius-sm, 10px); background: var(--mf-primary-50, #f2f9fb); }
            .nd-form .nd-unit i { color: var(--mf-primary, #0c7187); font-size: 1.15rem; }
            .nd-form .nd-unit strong { display: block; color: var(--mf-text, #0f172a); }
            .nd-form .nd-unit small { color: var(--mf-text-muted, #64748b); }
            .nd-drop { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; gap: .25rem;
                min-height: 150px; padding: 1.25rem; border: 2px dashed #c9d6e0; border-radius: var(--mf-radius-sm, 10px); background: var(--mf-surface-2, #fafbfc);
                color: var(--mf-text-2, #475569); cursor: pointer; transition: border-color .15s, background .15s; margin: 0; font-weight: 400; }
            .nd-drop:hover, .nd-drop.is-over, .nd-drop:focus-within { border-color: var(--mf-primary, #0c7187); background: var(--mf-primary-50, #f2f9fb); }
            .nd-drop i { font-size: 1.9rem; color: var(--mf-primary, #0c7187); margin-bottom: .25rem; }
            .nd-drop .nd-drop-title { font-weight: 600; color: var(--mf-text, #0f172a); }
            .nd-drop .nd-drop-name { font-weight: 600; color: var(--mf-primary-dark, #085468); word-break: break-all; }
            .nd-drop input[type=file] { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
            .nd-preview { height: 100%; min-height: 320px; display: flex; flex-direction: column; border: 1px solid var(--mf-border, #e6ebf1); border-radius: var(--mf-radius-sm, 10px); background: var(--mf-surface-2, #fafbfc); overflow: hidden; }
            .nd-preview-head { padding: .6rem 1rem; border-bottom: 1px solid var(--mf-border, #e6ebf1); font-weight: 600; color: var(--mf-text-2, #475569); background: #fff; }
            .nd-preview-body { flex: 1; display: flex; align-items: center; justify-content: center; padding: 1rem; min-height: 260px; }
            .nd-preview-body img { max-width: 100%; max-height: 420px; object-fit: contain; border-radius: 6px; box-shadow: var(--mf-shadow, 0 1px 2px rgba(15,23,42,.04)); background: #fff; }
            .nd-preview-empty { text-align: center; color: var(--mf-text-muted, #64748b); }
            .nd-preview-empty i { font-size: 2.6rem; display: block; margin-bottom: .5rem; opacity: .55; }
            .nd-preview-foot { padding: .5rem 1rem; border-top: 1px solid var(--mf-border, #e6ebf1); font-size: .85rem; color: var(--mf-text-muted, #64748b); background: #fff; word-break: break-all; }
            @media (max-width: 991.98px) { .nd-preview { min-height: 240px; margin-top: .5rem; } }
        </style>

        <section class="content">
            <div class="container-fluid">
                <div class="card card-primary card-outline nd-form">
                    <form action="{{ $diagram ? route('network_diagrams.update', $diagram->id) : route('network_diagrams.store') }}"
                          method="POST" enctype="multipart/form-data">
                        @csrf
                        @if ($diagram) @method('PUT') @endif
                        <div class="card-body">
                            <div class="row">
                                <div class="col-lg-7">
                                    <div class="form-group">
                                        @if ($chooseDepartment)
                                            <label for="department_id">ชื่อหน่วยงาน</label>
                                            <select name="department_id" id="department_id" class="form-control" required>
                                                <option value="">-- เลือกหน่วยงาน --</option>
                                                @foreach ($departments as $d)
                                                    <option value="{{ $d->id }}" @selected((string) old('department_id', $diagram?->department_id) === (string) $d->id)>{{ $deptLabel($d) }}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            <label>หน่วยงาน</label>
                                            @if ($fixedDept)
                                                <div class="nd-unit">
                                                    <i class="fas fa-building" aria-hidden="true"></i>
                                                    <div>
                                                        <strong>{{ $deptLabel($fixedDept) }}</strong>
                                                        <small>ผังจะบันทึกเป็นของหน่วยนี้ตามบัญชีที่เข้าสู่ระบบ</small>
                                                    </div>
                                                </div>
                                            @else
                                                <div class="alert alert-danger mb-0">บัญชีของคุณยังไม่ได้ผูกกับหน่วยงาน ติดต่อ superadmin</div>
                                            @endif
                                        @endif
                                        @error('department_id')<small class="text-danger d-block">{{ $message }}</small>@enderror
                                    </div>

                                    <div class="form-group">
                                        <label for="file">ไฟล์ผังเครือข่าย</label>
                                        {{-- ห่อด้วย div: กันดอกจันอัตโนมัติของธีม (.form-group > label::after) ไปโผล่ในกล่องวางไฟล์ --}}
                                        <div><label class="nd-drop" id="ndDrop" for="file">
                                            <i class="fas fa-cloud-upload-alt" aria-hidden="true"></i>
                                            <span class="nd-drop-title" id="ndDropTitle">{{ $diagram ? 'เลือกไฟล์ใหม่เฉพาะเมื่อต้องการเปลี่ยน' : 'ลากไฟล์มาวาง หรือคลิกเพื่อเลือกไฟล์' }}</span>
                                            <span class="nd-drop-name" id="ndDropName"></span>
                                            <small>JPG, PNG หรือ PDF · ไม่เกิน 20 MB</small>
                                            <input type="file" name="file" id="file" accept=".jpg,.jpeg,.png,.pdf" @required(!$diagram)>
                                        </label></div>
                                        @error('file')<small class="text-danger d-block">{{ $message }}</small>@enderror
                                    </div>

                                    <div class="form-group mb-lg-0">
                                        <label for="note">หมายเหตุ</label>
                                        <input type="text" name="note" id="note" class="form-control" maxlength="500"
                                               value="{{ old('note', $diagram?->note) }}" placeholder="เช่น ผังอาคาร 1 ชั้น 2 / ปรับปรุง ธ.ค. 69">
                                        @error('note')<small class="text-danger">{{ $message }}</small>@enderror
                                    </div>
                                </div>

                                <div class="col-lg-5">
                                    <div class="nd-preview">
                                        <div class="nd-preview-head"><i class="far fa-eye mr-1" aria-hidden="true"></i> ตัวอย่างผัง</div>
                                        <div class="nd-preview-body" id="ndPreview">
                                            @if ($currentIsImage)
                                                <img src="{{ route('network_diagrams.file', $diagram->id) }}" alt="ผังเครือข่ายปัจจุบัน">
                                            @elseif ($diagram)
                                                <div class="nd-preview-empty"><i class="far fa-file-pdf text-danger" aria-hidden="true"></i>ไฟล์ PDF</div>
                                            @else
                                                <div class="nd-preview-empty"><i class="far fa-image" aria-hidden="true"></i>ยังไม่ได้เลือกไฟล์</div>
                                            @endif
                                        </div>
                                        <div class="nd-preview-foot" id="ndPreviewFoot">
                                            @if ($diagram)
                                                ไฟล์ปัจจุบัน:
                                                <a href="{{ route('network_diagrams.file', $diagram->id) }}" target="_blank" rel="noopener">{{ $diagram->original_name }}</a>
                                            @else
                                                เลือกไฟล์แล้วจะแสดงตัวอย่างตรงนี้
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary" @disabled(!$chooseDepartment && !$fixedDept)>บันทึก</button>
                            <a href="{{ route('network_diagrams.index') }}" class="btn btn-default ml-2">ยกเลิก</a>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            var input = document.getElementById('file');
            var drop = document.getElementById('ndDrop');
            var nameEl = document.getElementById('ndDropName');
            var preview = document.getElementById('ndPreview');
            var foot = document.getElementById('ndPreviewFoot');
            if (!input) return;
            var url = null;

            function size(b) { return b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; }
            function empty(icon, text) {
                var box = document.createElement('div');
                box.className = 'nd-preview-empty';
                var i = document.createElement('i');
                i.className = icon;
                box.appendChild(i);
                box.appendChild(document.createTextNode(text));
                return box;
            }

            input.addEventListener('change', function () {
                var f = input.files && input.files[0];
                if (url) { URL.revokeObjectURL(url); url = null; }
                if (!f) return;
                nameEl.textContent = f.name;
                foot.textContent = f.name + ' · ' + size(f.size) + (f.size > 20 * 1048576 ? ' — ใหญ่เกิน 20 MB' : '');
                preview.innerHTML = '';
                if (/^image\/(png|jpeg)$/.test(f.type)) {
                    url = URL.createObjectURL(f);
                    var img = document.createElement('img');
                    img.src = url;
                    img.alt = 'ตัวอย่างผังที่เลือก';
                    preview.appendChild(img);
                } else if (f.type === 'application/pdf') {
                    preview.appendChild(empty('far fa-file-pdf text-danger', 'ไฟล์ PDF (ดูได้หลังบันทึก)'));
                } else {
                    preview.appendChild(empty('fas fa-exclamation-triangle text-warning', 'รองรับเฉพาะ JPG, PNG หรือ PDF'));
                }
            });
            ['dragenter', 'dragover'].forEach(function (e) { drop.addEventListener(e, function () { drop.classList.add('is-over'); }); });
            ['dragleave', 'drop'].forEach(function (e) { drop.addEventListener(e, function () { drop.classList.remove('is-over'); }); });
        })();
    </script>
@endsection
