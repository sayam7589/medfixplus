{{-- ประเภทสินทรัพย์ 3 กลุ่ม (สาย สอ. 14 รายการ / คอมพิวเตอร์อื่นๆ / อื่นๆ) + ช่องระบุเมื่อเลือก "อื่นๆ"
     ต้องส่ง: $types (จัดกลุ่มแล้วจาก InvController::typeOptions), $selectedType, $selectedOther --}}
{{-- ช่อง "ระบุ" แสดงข้างช่องประเภทในแถวเดียวกัน (ไม่ทิ้งช่องว่างด้านซ้าย) · จอเล็กจะเรียงลงล่างเอง --}}
<div class="form-row">
    <div class="col form-group">
        <label for="inv_type">ประเภทสินทรัพย์</label>
        <select name="inv_type" class="form-control" id="inv_type" required>
            <option value="">-- เลือกประเภทสินทรัพย์ --</option>
            @foreach ($types as $group => $groupTypes)
                <optgroup label="{{ $group === 0 ? 'ประเภทเดิม (รอจัดกลุ่ม)' : \App\Support\InventoryTypeCatalog::groupLabel($group) }}">
                    @foreach ($groupTypes as $type)
                        <option value="{{ $type->id }}" data-group="{{ (int) $type->type_group }}" data-computer="{{ $type->is_computer ? 1 : 0 }}"
                            @selected((string) $selectedType === (string) $type->id)>{{ $type->type_name }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        @error('inv_type')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-sm-6 form-group" id="inv_type_other_group" style="display:none">
        <label for="inv_type_other">ระบุประเภท (อื่นๆ)</label>
        <input type="text" name="inv_type_other" id="inv_type_other" class="form-control" maxlength="255"
            value="{{ $selectedOther }}" placeholder="เช่น Monitor, เครื่องสำรองไฟ">
        @error('inv_type_other')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var select = document.getElementById('inv_type');
        var box = document.getElementById('inv_type_other_group');
        var input = document.getElementById('inv_type_other');
        function syncOther() {
            var opt = select.options[select.selectedIndex];
            var isOther = !!opt && opt.dataset.group === '3';
            box.style.display = isOther ? '' : 'none';
            input.required = isOther;
        }
        select.addEventListener('change', syncOther);
        syncOther();
    });
</script>
