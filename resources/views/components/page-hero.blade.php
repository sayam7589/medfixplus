{{-- หัวหน้าของทุกหน้า (2.11.0) — ชื่อหน้า + breadcrumb + คำอธิบาย + ปุ่มหลัก + ภาพประกอบตามเรื่อง
     ใช้: <x-page-hero art="repair" subtitle="..."> <x-slot:title>ชื่อหน้า</x-slot:title> <x-slot:crumbs><li ...></x-slot:crumbs> <x-slot:actions>ปุ่ม</x-slot:actions> </x-page-hero>
     หน้าฟอร์ม/หน้าย่อยใช้ compact + icon (ไม่มีภาพประกอบ ให้พื้นที่กับงานกรอก) --}}
@props(['art' => null, 'icon' => null, 'subtitle' => null, 'compact' => false, 'back' => null])
<section class="content-header mf-page-hero-wrap">
    <div class="container-fluid">
        <div class="mf-page-hero{{ $compact ? ' is-compact' : '' }}">
            @if ($icon)
                <span class="mf-page-hero-icon" aria-hidden="true"><i class="fas fa-{{ $icon }}"></i></span>
            @endif
            <div class="mf-page-hero-text">
                @isset($crumbs)
                    <ol class="breadcrumb">{{ $crumbs }}</ol>
                @endisset
                <h1>{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mf-page-hero-sub">{{ $subtitle }}</p>
                @endif
                @isset($sub)
                    <p class="mf-page-hero-sub">{{ $sub }}</p>
                @endisset
                @isset($actions)
                    <div class="mf-page-hero-actions">{{ $actions }}</div>
                @endisset
            </div>
            @if ($art && ! $compact)
                @include('components.art.' . $art)
            @endif
            {{-- 2.15.0: ปุ่มกลับมุมขวาบน (หน้าฟอร์ม/หน้าย่อย) --}}
            @if ($back)
                <a href="{{ $back }}" class="btn btn-default btn-sm mf-hero-back"><i class="fas fa-arrow-left" aria-hidden="true"></i> กลับ</a>
            @endif
        </div>
    </div>
</section>
