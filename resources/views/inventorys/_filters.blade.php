{{-- ตัวกรองหน้าข้อมูลสินทรัพย์ (2.10.0) — ทำงานฝั่งเบราว์เซอร์ร่วมกับตาราง · Export ได้เฉพาะรายการที่กรอง
     แถว 1: กลุ่มสินทรัพย์เป็นแท็บพร้อมจำนวน · แถว 2: ค้นหา + ตัวกรองหลัก (ที่เหลือพับเก็บ) · แถว 3: ผลลัพธ์ + ตัวกรองที่ใช้อยู่ + ปุ่มทำงานกับรายการ
     ตัวเลขในแท็บและในตัวเลือกนับจากข้อมูลที่ผู้ใช้คนนี้เห็นจริง ตามตัวกรองช่องอื่นที่เลือกอยู่ --}}
@php
    use App\Support\InventoryTypeCatalog as Cat;
    $hasLegacy = $filterTypes->contains(fn ($t) => (int) $t['group'] === 0);
@endphp
<div class="mf-listbar" id="invFilters">
    <div class="mf-seg" id="fGroup" role="group" aria-label="กลุ่มสินทรัพย์" data-filter="group">
        <button type="button" class="mf-seg-item is-active" data-value="" aria-pressed="true">
            ทั้งหมด <span class="mf-count" aria-hidden="true"></span>
        </button>
        @foreach (Cat::GROUP_LABELS as $g => $label)
            <button type="button" class="mf-seg-item" data-value="{{ $g }}" aria-pressed="false">
                {{ $g }}. {{ $label }} <span class="mf-count" aria-hidden="true"></span>
            </button>
        @endforeach
        {{-- 2.9.1: แสดงเฉพาะเมื่อยังมีสินทรัพย์ประเภทเดิมที่ผู้ใช้คนนี้เห็น --}}
        @if ($hasLegacy)
            <button type="button" class="mf-seg-item is-legacy" data-value="0" aria-pressed="false" title="สินทรัพย์ที่ยังใช้ประเภทเดิม รอจัดกลุ่ม">
                {{ Cat::UNGROUPED_LABEL }} <span class="mf-count" aria-hidden="true"></span>
            </button>
        @endif
    </div>

    <div class="mf-filterbar">
        <div class="mf-field mf-field-search">
            <label for="fSearch">ค้นหา</label>
            <div class="mf-search">
                <i class="fas fa-search" aria-hidden="true"></i>
                <input type="search" id="fSearch" class="form-control" autocomplete="off"
                       placeholder="ชื่อเครื่อง, เลขครุภัณฑ์, MAC, ผู้ถือครอง">
            </div>
        </div>
        <div class="mf-field">
            <label for="fType">ประเภทสินทรัพย์</label>
            <select id="fType" class="form-control" data-filter="type">
                <option value="">ทุกประเภท</option>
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
        <div class="mf-field">
            <label for="fGong">หน่วยผู้ใช้</label>
            <select id="fGong" class="form-control" data-filter="gong">
                <option value="">ทุกหน่วย</option>
                @foreach ($filterUnits as $gong => $panags)
                    <option value="{{ $gong }}">{{ $gong }}</option>
                @endforeach
            </select>
        </div>
        <div class="mf-field">
            <label for="fPanag">แผนก</label>
            <select id="fPanag" class="form-control" data-filter="panag">
                <option value="">ทุกแผนก</option>
                @foreach ($filterUnits as $gong => $panags)
                    @foreach ($panags as $panag)
                        <option value="{{ $panag }}" data-gong="{{ $gong }}">{{ $panag }}</option>
                    @endforeach
                @endforeach
            </select>
        </div>
        <div class="mf-field">
            <label for="fStatus">สถานะการใช้งาน</label>
            <select id="fStatus" class="form-control" data-filter="status">
                <option value="">ทุกสถานะ</option>
                <option value="ใช้งาน">ใช้งาน</option>
                <option value="ไม่ใช้งาน">ไม่ใช้งาน</option>
            </select>
        </div>
        <button type="button" class="btn btn-default mf-more-toggle" id="fMoreToggle" aria-expanded="false" aria-controls="fMore">
            <i class="fas fa-filter" aria-hidden="true"></i> ตัวกรองเพิ่มเติม
            <span class="mf-count is-hidden" id="fMoreCount"></span>
            <i class="fas fa-chevron-down" aria-hidden="true"></i>
        </button>

        <div class="mf-filter-more" id="fMore" hidden>
            <div class="mf-field">
                <label for="fNetwork">เครือข่ายที่ใช้</label>
                <select id="fNetwork" class="form-control" data-filter="network">
                    <option value="">ทุกเครือข่าย</option>
                    @foreach (Cat::NETWORKS as $n)
                        <option value="{{ $n }}">{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mf-field">
                <label for="fUsage">ประเภทการใช้งาน</label>
                <select id="fUsage" class="form-control" data-filter="usage">
                    <option value="">ทุกประเภทการใช้งาน</option>
                    @foreach ($filterUsages as $u)
                        <option value="{{ $u }}">{{ $u }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="mf-resultbar">
        <div class="mf-result-count" id="fSummary" aria-live="polite"></div>
        <div class="mf-chips" id="fChips"></div>
        <button type="button" id="fClear" class="btn btn-link btn-sm mf-clear" hidden>ล้างตัวกรองทั้งหมด</button>
        <div class="mf-result-actions">
            <button type="button" id="sendSelected" class="btn btn-sm mf-btn-soft" disabled title="ติ๊กเลือกแถวในตารางก่อน">
                <i class="fas fa-qrcode" aria-hidden="true"></i> พิมพ์ QR ที่เลือก <span class="mf-count is-hidden" id="selCount"></span>
            </button>
            <div id="invExport" class="mf-export"></div>
        </div>
    </div>
</div>
