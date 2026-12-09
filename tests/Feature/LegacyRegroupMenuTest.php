<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Support\InventoryTypeCatalog;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * 2.9.1 — ซ่อนเมนู/ตัวเลือก "ประเภทเดิม" เมื่อจัดกลุ่มของเก่าครบแล้ว
 */
class LegacyRegroupMenuTest extends TestCase
{
    use MedfixDatabase;

    public function test_regroup_menu_and_ungrouped_filter_hide_when_no_legacy_left(): void
    {
        $dep = $this->makeDepartment('SV', ['gong' => 'กองบริการ']);
        $legacy = $this->legacyType('Desktop', true);
        $inv = $this->makeInventory($dep, ['inv_type' => $legacy]);
        $super = $this->makeUser(['user', 'admin', 'superadmin', 'SV']);
        $admin = $this->makeUser(['user', 'admin', 'SV']);

        // ยังมีของเก่า → เมนูแสดงพร้อมจำนวน · ตัวกรองมีตัวเลือกยังไม่จัดกลุ่ม
        $this->assertSame(1, InventoryTypeCatalog::legacyInventoryCount());
        $this->actingAs($super)->get('/dashboard')->assertSee('id="menuRegroup"', false);
        $this->actingAs($admin)->get('/inventorys_index')->assertSee('class="mf-seg-item is-legacy" data-value="0"', false); // 2.10.0: แท็บแทนตัวเลือก
        $this->actingAs($admin)->get('/dashboard')->assertDontSee('id="menuRegroup"', false);

        // จัดกลุ่มครบ → ซ่อนทั้งเมนูและตัวเลือก แต่หน้าเดิมยังเปิดได้ (ว่าง)
        Inventory::whereKey($inv->id)->update(['inv_type' => $this->typeId('เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน')]);
        $this->assertSame(0, InventoryTypeCatalog::legacyInventoryCount());
        $this->actingAs($super)->get('/dashboard')->assertDontSee('id="menuRegroup"', false);
        $this->actingAs($super)->get('/inventorys_index')->assertDontSee('data-value="0"', false);
        $this->actingAs($super)->get('/inventory_types/regroup')->assertOk();

        // ของเก่าโผล่มาอีก → เมนูกลับมาเอง
        $this->makeInventory($dep, ['inv_type' => $legacy]);
        $this->actingAs($super)->get('/dashboard')->assertSee('id="menuRegroup"', false);
    }
}
