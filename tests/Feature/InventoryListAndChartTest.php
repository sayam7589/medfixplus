<?php

namespace Tests\Feature;

use App\Support\InventoryTypeCatalog;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * อุซางิ — กราฟประเภทครุภัณฑ์แยกกลุ่ม + ตาราง/ตัวกรองหน้าข้อมูลสินทรัพย์ (2026-12-08)
 */
class InventoryListAndChartTest extends TestCase
{
    use MedfixDatabase;

    private $dep;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dep = $this->makeDepartment('SV', ['gong' => 'กองบริการ', 'panag' => 'แผนกธุรการ']);
    }

    private function seedMix(): void
    {
        $office = $this->typeId('เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน');
        $p1 = $this->typeId('เครื่องคอมพิวเตอร์ สำหรับงานประมวลผล แบบที่ 1');
        $other = $this->typeId(InventoryTypeCatalog::OTHER_TYPE);
        $desktop = $this->legacyType('Desktop', true);
        foreach ([$office, $office, $p1, $desktop] as $t) {
            $this->makeInventory($this->dep, ['inv_type' => $t]);
        }
        $this->makeInventory($this->dep, ['inv_type' => $other, 'inv_type_other' => 'Monitor']);
        $this->makeInventory($this->dep, ['inv_type' => $other, 'inv_type_other' => 'Monitor']);
    }

    public function test_chart_overview_counts_per_group_including_ungrouped(): void
    {
        $this->seedMix();
        $admin = $this->makeUser(['user', 'admin', 'SV']);
        $json = $this->actingAs($admin)->getJson('/dashboard/inv-type-counts?gong=' . urlencode('กองบริการ'))->assertOk()->json();

        $this->assertSame('groups', $json['mode']);
        $this->assertSame([1, 2, 3, 0], $json['keys']);
        $this->assertSame([2, 1, 2, 1], $json['data']);
        $this->assertSame(InventoryTypeCatalog::UNGROUPED_LABEL, $json['labels'][3]);
    }

    public function test_chart_group_drilldown_uses_short_names_and_full_tooltip(): void
    {
        $this->seedMix();
        $admin = $this->makeUser(['user', 'admin', 'SV']);
        $g1 = $this->actingAs($admin)->getJson('/dashboard/inv-type-counts?group=1&gong=' . urlencode('กองบริการ'))->json();
        $this->assertSame('types', $g1['mode']);
        $this->assertSame(['คอมสำนักงาน'], $g1['labels']);
        $this->assertSame(['เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน'], $g1['full']);
        $this->assertSame([2], $g1['data']);

        $g3 = $this->actingAs($admin)->getJson('/dashboard/inv-type-counts?group=3&gong=' . urlencode('กองบริการ'))->json();
        $this->assertSame(['Monitor'], $g3['labels']);
        $this->assertSame(['อื่นๆ: Monitor'], $g3['full']);

        $g0 = $this->actingAs($admin)->getJson('/dashboard/inv-type-counts?group=0&gong=' . urlencode('กองบริการ'))->json();
        $this->assertSame(['Desktop'], $g0['labels']);
    }

    public function test_dashboard_has_group_select(): void
    {
        $admin = $this->makeUser(['user', 'admin', 'SV']);
        $this->actingAs($admin)->get('/dashboard')->assertOk()
            ->assertSee('id="groupSelect"', false)->assertSee('1. อุปกรณ์สาย สอ. 14 รายการ')->assertSee("type: 'horizontalBar'", false);
    }

    public function test_list_shows_holder_department_and_status_text(): void
    {
        $this->makeInventory($this->dep, ['inv_status' => 1, 'inv_os_copyright' => 0, 'inv_name' => 'PC-HOLDER']);
        $admin = $this->makeUser(['user', 'admin', 'SV']);
        $html = $this->actingAs($admin)->get('/inventorys_index')->assertOk()->getContent();

        $this->assertStringContainsString('<th>แผนก</th>', $html);
        $this->assertStringContainsString('<th>ผู้ถือครอง</th>', $html);
        $this->assertStringContainsString('<td>น.อ. สมมติ ทดสอบ</td>', $html, 'ยศ ชื่อ สกุล รวมคอลัมน์เดียว');
        $this->assertStringContainsString('<td>แผนกธุรการ</td>', $html);
        $this->assertStringContainsString('<td>ใช้งาน</td>', $html, 'สถานะเป็นคำ ไม่ใช่ 1/0');
        $this->assertStringContainsString('<td>ไม่มี</td>', $html, 'ลิขสิทธิ์เป็นคำ');
        $this->assertStringContainsString('data-status="ใช้งาน"', $html);
        $this->assertStringContainsString('data-gong="กองบริการ"', $html);
        // แผนกอยู่ถัดจากหน่วยผู้ใช้
        $this->assertLessThan(strpos($html, '<th>แผนก</th>'), strpos($html, '<th>หน่วยผู้ใช้</th>'));
    }

    public function test_filters_offer_only_values_the_admin_can_see(): void
    {
        $this->seedMix();
        $otherDep = $this->makeDepartment('ZZ', ['gong' => 'กองลับ', 'panag' => 'แผนกลับ']);
        $this->makeInventory($otherDep, ['inv_type' => $this->typeId('คอมพิวเตอร์แท็บเล็ต')]);
        $admin = $this->makeUser(['user', 'admin', 'SV']);

        $html = $this->actingAs($admin)->get('/inventorys_index')->assertOk()->getContent();
        $this->assertStringContainsString('id="fGroup"', $html);
        $this->assertStringContainsString('id="fPanag"', $html);
        $this->assertStringContainsString('>คอมสำนักงาน</option>', $html);
        $this->assertStringContainsString('>Desktop</option>', $html);
        $this->assertStringNotContainsString('กองลับ', $html, 'ไม่รั่วชื่อหน่วยอื่น');
        $this->assertStringNotContainsString('แผนกลับ', $html);
        $this->assertStringNotContainsString('>แท็บเล็ต</option>', $html, 'ประเภทที่มีแค่ในหน่วยอื่นไม่ขึ้นในตัวเลือก');
    }
}
