@extends('layouts.adminlte')

@section('title', $diagram ? 'แก้ไขผังเครือข่าย' : 'เพิ่มผังเครือข่าย')

@section('content')
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6"><h1>{{ $diagram ? 'แก้ไขผังเครือข่าย' : 'เพิ่มผังเครือข่าย' }}</h1></div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('network_diagrams.index') }}">ผังเครือข่าย</a></li>
                            <li class="breadcrumb-item active">{{ $diagram ? 'แก้ไข' : 'เพิ่ม' }}</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="card card-primary card-outline" style="max-width:720px">
                    <form action="{{ $diagram ? route('network_diagrams.update', $diagram->id) : route('network_diagrams.store') }}"
                          method="POST" enctype="multipart/form-data">
                        @csrf
                        @if ($diagram) @method('PUT') @endif
                        <div class="card-body">
                            <div class="form-group">
                                <label for="department_id">ชื่อหน่วยงาน</label>
                                <select name="department_id" id="department_id" class="form-control" required>
                                    <option value="">-- เลือกหน่วยงาน --</option>
                                    @foreach ($departments as $d)
                                        <option value="{{ $d->id }}" @selected((string) old('department_id', $diagram?->department_id) === (string) $d->id)>
                                            {{ trim(collect([$d->gong, $d->fay, $d->panag])->filter()->implode(' / ') . ($d->short_name ? " ({$d->short_name})" : '')) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('department_id')<small class="text-danger">{{ $message }}</small>@enderror
                                @if ($departments->isEmpty())
                                    <small class="text-danger d-block">บัญชีของคุณยังไม่ได้ผูกกับหน่วยงาน ติดต่อ superadmin</small>
                                @endif
                            </div>

                            <div class="form-group">
                                <label for="file">ไฟล์ผังเครือข่าย (JPG, PNG, PDF ไม่เกิน 20 MB)</label>
                                @if ($diagram)
                                    <p class="mb-1">
                                        ไฟล์ปัจจุบัน:
                                        <a href="{{ route('network_diagrams.file', $diagram->id) }}" target="_blank" rel="noopener">{{ $diagram->original_name }}</a>
                                        <small class="text-muted">— เลือกไฟล์ใหม่เฉพาะเมื่อต้องการเปลี่ยน</small>
                                    </p>
                                @endif
                                <input type="file" name="file" id="file" class="form-control-file" accept=".jpg,.jpeg,.png,.pdf" @required(!$diagram)>
                                @error('file')<small class="text-danger d-block">{{ $message }}</small>@enderror
                            </div>

                            <div class="form-group">
                                <label for="note">หมายเหตุ</label>
                                <input type="text" name="note" id="note" class="form-control" maxlength="500"
                                       value="{{ old('note', $diagram?->note) }}" placeholder="เช่น ผังอาคาร 1 ชั้น 2 / ปรับปรุง ธ.ค. 69">
                                @error('note')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">บันทึก</button>
                            <a href="{{ route('network_diagrams.index') }}" class="btn btn-default ml-2">ยกเลิก</a>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>
@endsection
