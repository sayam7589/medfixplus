{{-- การ์ดสรุปตัวเลข (2.11.0) — ใช้ร่วมทั้งระบบ หน้าตาเดียวกับการ์ดใน dashboard
     tone: success | warning | primary | info | muted · href = ลิงก์ไปหน้าที่เกี่ยวข้อง
     filter/filterValue = ปุ่มกรองของหน้ารายการสินทรัพย์ (data-kpi-filter)
     search (+ searchCol, regex) = ปุ่มค้นในตาราง DataTables ของหน้า (ตัวจัดการกลางอยู่ใน layout) · search="" = ล้างการค้น --}}
@props(['label', 'value', 'sub' => null, 'icon' => 'circle', 'tone' => 'primary', 'href' => null, 'link' => null, 'filter' => null, 'filterValue' => null, 'search' => null, 'searchCol' => null, 'regex' => false, 'col' => 'col-lg-3 col-6'])
<div class="{{ $col }}">
    <div {{ $attributes->merge(['class' => 'mf-kpi is-' . $tone]) }}>
        <div class="mf-kpi-top">
            <div>
                <p class="mf-kpi-label">{{ $label }}</p>
                <h3 class="mf-kpi-value">{{ is_numeric($value) ? number_format($value) : $value }}</h3>
                @if ($sub !== null)
                    <p class="mf-kpi-sub">{{ $sub }}</p>
                @endif
            </div>
            <span class="mf-kpi-icon is-{{ $tone }}"><i class="fas fa-{{ $icon }}" aria-hidden="true"></i></span>
        </div>
        @if ($search !== null)
            <button type="button" class="mf-kpi-link" data-kpi-search="{{ $search }}" @if ($searchCol !== null) data-kpi-col="{{ $searchCol }}" @endif @if ($regex) data-kpi-regex="1" @endif>{{ $link }} <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
        @elseif ($filter)
            <button type="button" class="mf-kpi-link" data-kpi-filter="{{ $filter }}" data-value="{{ $filterValue }}">{{ $link }} <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
        @elseif ($href)
            <a href="{{ $href }}" class="mf-kpi-link">{{ $link }} <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        @elseif ($link)
            <span class="mf-kpi-link">{{ $link }}</span>
        @endif
    </div>
</div>
