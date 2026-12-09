{{-- ตัวกรองหน้าข้อมูลสินทรัพย์ (ทำงานฝั่งเบราว์เซอร์ร่วมกับช่องค้นหาของตาราง · Export ได้เฉพาะรายการที่กรอง) --}}
@php
    use App\Support\InventoryTypeCatalog as Cat;
@endphp
<div class="mf-filters mb-3" id="invFilters">
    <div class="form-row">
        <div class="col-6 col-md-3 mb-2">
            <label for="fGroup" class="small mb-1">กลุ่มสินทรัพย์</label>
            <select id="fGroup" class="form-control form-control-sm" data-filter="group">
                <option value="">ทั้งหมด</option>
                @foreach (Cat::GROUP_LABELS as $g => $label)
                    <option value="{{ $g }}">{{ $g }}. {{ $label }}</option>
                @endforeach
                {{-- 2.9.1: แสดงเฉพาะเมื่อยังมีสินทรัพย์ประเภทเดิมที่ผู้ใช้คนนี้เห็น --}}
                @if ($filterTypes->contains(fn ($t) => (int) $t['group'] === 0))
                    <option value="0">{{ Cat::UNGROUPED_LABEL }} (ประเภทเดิม)</option>
                @endif
            </select>
        </div>
        <div class="col-6 col-md-3 mb-2">
            <label for="fType" class="small mb-1">ประเภทสินทรัพย์</label>
            <select id="fType" class="form-control form-control-sm" data-filter="type">
                <option value="">ทั้งหมด</option>
                {{-- ชื่อ + หัวกลุ่มเหมือนช่องประเภทในหน้าเพิ่ม/แก้ไขสินทรัพย์ --}}
                @foreach ($filterTypes->groupBy('group') as $g => $groupTypes)
                    <optgroup label="{{ (int) $g === 0 ? 'ประเภทเดิม (รอจัดกลุ่ม)' : Cat::groupLabel((int) $g) }}" data-group="{{ $g }}">
                        @foreach ($groupTypes as $t)
                            <option value="{{ $t['id'] }}" data-group="{{ $t['group'] }}" title="{{ $t['full'] }}">{{ $t['label'] }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3 mb-2">
            <label for="fGong" class="small mb-1">หน่วยผู้ใช้</label>
            <select id="fGong" class="form-control form-control-sm" data-filter="gong">
                <option value="">ทั้งหมด</option>
                @foreach ($filterUnits as $gong => $panags)
                    <option value="{{ $gong }}">{{ $gong }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3 mb-2">
            <label for="fPanag" class="small mb-1">แผนก</label>
            <select id="fPanag" class="form-control form-control-sm" data-filter="panag">
                <option value="">ทั้งหมด</option>
                @foreach ($filterUnits as $gong => $panags)
                    @foreach ($panags as $panag)
                        <option value="{{ $panag }}" data-gong="{{ $gong }}">{{ $panag }}</option>
                    @endforeach
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3 mb-2">
            <label for="fStatus" class="small mb-1">สถานะการใช้งาน</label>
            <select id="fStatus" class="form-control form-control-sm" data-filter="status">
                <option value="">ทั้งหมด</option>
                <option value="ใช้งาน">ใช้งาน</option>
                <option value="ไม่ใช้งาน">ไม่ใช้งาน</option>
            </select>
        </div>
        <div class="col-6 col-md-3 mb-2">
            <label for="fNetwork" class="small mb-1">เครือข่ายที่ใช้</label>
            <select id="fNetwork" class="form-control form-control-sm" data-filter="network">
                <option value="">ทั้งหมด</option>
                @foreach (Cat::NETWORKS as $n)
                    <option value="{{ $n }}">{{ $n }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3 mb-2">
            <label for="fUsage" class="small mb-1">ประเภทการใช้งาน</label>
            <select id="fUsage" class="form-control form-control-sm" data-filter="usage">
                <option value="">ทั้งหมด</option>
                @foreach ($filterUsages as $u)
                    <option value="{{ $u }}">{{ $u }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3 mb-2 d-flex align-items-end">
            <button type="button" id="fClear" class="btn btn-outline-secondary btn-sm btn-block text-nowrap">ล้างตัวกรอง</button>
        </div>
    </div>
    <div class="small text-muted" id="fSummary" aria-live="polite"></div>
</div>
