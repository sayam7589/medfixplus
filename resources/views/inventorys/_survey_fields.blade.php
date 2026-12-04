{{-- ช่องจากไฟล์สำรวจคอมพิวเตอร์: เครือข่ายที่ใช้ + ประเภทการใช้งาน
     ต้องส่ง: $selectedNetwork, $selectedUsage --}}
@php
    $usageOptions = \App\Support\InventoryTypeCatalog::USAGE_TYPES;
    if ($selectedUsage && !in_array($selectedUsage, $usageOptions, true)) {
        $usageOptions[] = $selectedUsage; // ค่าเดิมที่ไม่อยู่ในรายการยังเลือกค้างไว้ได้
    }
@endphp
<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="inv_network">เครือข่ายที่ใช้</label>
            <select name="inv_network" id="inv_network" class="form-control">
                <option value="">-- ไม่ระบุ --</option>
                @foreach (\App\Support\InventoryTypeCatalog::NETWORKS as $network)
                    <option value="{{ $network }}" @selected($selectedNetwork === $network)>{{ $network }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="inv_usage_type">ประเภทการใช้งาน</label>
            <select name="inv_usage_type" id="inv_usage_type" class="form-control">
                <option value="">-- ไม่ระบุ --</option>
                @foreach ($usageOptions as $usage)
                    <option value="{{ $usage }}" @selected($selectedUsage === $usage)>{{ $usage }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
