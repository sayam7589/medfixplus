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

    private function between(string $html, string $start, string $end): string
    {
        $a = strpos($html, $start);

        return substr($html, $a, strpos($html, $end, $a) - $a);
    }

    public function test_legacy_type_of_other_unit_is_not_offered(): void
    {
        $otherDep = $this->makeDepartment('ZZ', ['gong' => 'กองลับ']);
        $this->makeInventory($otherDep, ['inv_type' => $this->legacyType('Camera')]);
        $this->makeInventory($this->dep);
        $admin = $this->makeUser(['user', 'admin', 'SV']);
        $this->actingAs($admin)->get('/inventorys_index')->assertOk()->assertDontSee('>Camera</option>', false);
    }

    public function test_other_text_box_sits_beside_type_select(): void
    {
        $admin = $this->makeUser(['user', 'admin', 'SV']);
        $html = $this->actingAs($admin)->get('/inventorys_create')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<div class="form-row">\s*<div class="col form-group">\s*<label for="inv_type">/u', $html);
        $this->assertStringContainsString('<div class="col-sm-6 form-group" id="inv_type_other_group"', $html);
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
        $this->assertStringContainsString('>เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน</option>', $html);
        $this->assertStringContainsString('>Desktop</option>', $html);
        $this->assertStringNotContainsString('กองลับ', $html, 'ไม่รั่วชื่อหน่วยอื่น');
        $this->assertStringNotContainsString('แผนกลับ', $html);
        // ประเภทใน 3 กลุ่มขึ้นครบทุกรายการ (14 + 10 + อื่นๆ) แม้ยังไม่มีเครื่อง
        $this->assertStringContainsString('>คอมพิวเตอร์แท็บเล็ต</option>', $html);
        $this->assertStringNotContainsString('>แท็บเล็ต</option>', $html, 'ไม่ใช้ชื่อย่อในตัวกรองแล้ว');
        $this->assertSame(25 + 1, substr_count($this->between($html, 'id="fType"', '</select>'), '<option value="') - 1, '25 ประเภทใน 3 กลุ่ม + Desktop (ประเภทเดิมที่มีเครื่อง)');
    }

    /** 2.8.3: ชื่อประเภทในตัวกรอง = ชื่อในหน้าเพิ่ม/แก้ไข ทั้งชื่อ ลำดับ และหัวกลุ่ม */
    public function test_type_filter_uses_same_names_and_groups_as_create_form(): void
    {
        $admin = $this->makeUser(['user', 'admin', 'SV']);
        $opts = function (string $html, string $id) {
            preg_match_all('/<option value="(\d+)"[^>]*>([^<]+)<\/option>/u', $this->between($html, 'id="' . $id . '"', '</select>'), $m);
            return array_combine($m[1], array_map('trim', $m[2]));
        };
        $groups = function (string $html, string $id) {
            preg_match_all('/<optgroup label="([^"]+)"/u', $this->between($html, 'id="' . $id . '"', '</select>'), $m);
            return $m[1];
        };
        $index = $this->actingAs($admin)->get('/inventorys_index')->assertOk()->getContent();
        $create = $this->actingAs($admin)->get('/inventorys_create')->assertOk()->getContent();

        $this->assertNotEmpty($opts($create, 'inv_type'));
        $this->assertSame($opts($create, 'inv_type'), $opts($index, 'fType'));
        $this->assertSame($groups($create, 'inv_type'), $groups($index, 'fType'));
    }

    /** 2.10.0: แถบตัวกรองใหม่ — แท็บกลุ่ม · ค้นหา · ปุ่มหลักตามสิทธิ์ · พิมพ์ QR ไม่ยิงโดเมนตายตัว */
    public function test_list_toolbar_redesign(): void
    {
        $this->seedMix();
        $admin = $this->makeUser(['user', 'admin', 'SV']);
        $html = $this->actingAs($admin)->get('/inventorys_index')->assertOk()->getContent();

        $this->assertStringContainsString('<div class="card card-primary">', $html, 'มีพื้นการ์ด');
        $this->assertStringContainsString('6 รายการในหน่วยของคุณ', $html);
        $this->assertSame('laptop', InventoryTypeCatalog::icon('เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับงานสำนักงาน'));
        $this->assertSame('print', InventoryTypeCatalog::icon('เครื่องพิมพ์ Multifunction ชนิดเลเซอร์ หรือชนิด LED ขาวดำ'));
        $this->assertSame('chalkboard', InventoryTypeCatalog::icon('จอรับภาพ ชนิดมอเตอร์ไฟฟ้า'));
        $this->assertSame('tv', InventoryTypeCatalog::icon('อื่นๆ: Monitor'));
        $this->assertSame('cube', InventoryTypeCatalog::icon('อื่นๆ: เก้าอี้'));
        $this->assertStringContainsString('id="fSearch"', $html);
        $this->assertSame(5, substr_count($this->between($html, 'id="fGroup"', 'mf-filterbar'), 'class="mf-seg-item'), 'ทั้งหมด + 3 กลุ่ม + ยังไม่จัดกลุ่ม');
        $this->assertStringContainsString('>ทุกประเภท</option>', $html);
        $this->assertStringNotContainsString('class="btn btn-primary"><i class="fas fa-plus" aria-hidden="true"></i> เพิ่มบัญชีสินทรัพย์</a>', $html, '2.12.1: ปุ่มเพิ่มในหัวหน้าเอาออก (ใช้เมนูแถบข้าง)');
        $this->assertStringContainsString('<p>เพิ่มบัญชีสินทรัพย์</p>', $html, 'เมนูแถบข้างยังอยู่');
        $this->assertStringNotContainsString('inventory_import', $html, 'admin ไม่เห็นปุ่มนำเข้าไฟล์ (superadmin เท่านั้น)');
        $this->assertStringNotContainsString('medfix.site', $html, 'ไม่ยิงโดเมนตายตัว');
        $this->assertStringNotContainsString('font-awesome/6.0.0-beta3', $html, 'ใช้ไอคอนชุดเดียวกับทั้งระบบ');
        $this->assertStringNotContainsString("alert(", $html, 'ไม่ใช้ alert ของเบราว์เซอร์');
        // 2.12.1: หน้าพิมพ์ QR หลายรายการเปิดแบบ noopener (ไม่งั้นหน้าต่างพิมพ์ทำให้หน้ารายการค้าง)
        $this->assertStringContainsString("a.rel = 'noopener noreferrer';", $html);
        $this->assertStringContainsString("a.href = '/inventorys/mulqr?ids=' +", $html, 'URL ในสคริปต์เป็น relative (production เคยได้ http://)');
        $this->assertStringNotContainsString("window.open('" . route('inventorys.mulqr'), $html);
        $this->assertStringContainsString('aria-label="ลบ เครื่องทดสอบ"', $html, 'ปุ่มไอคอนมีชื่อให้โปรแกรมอ่านจอ');

        // หัวหน้า + ไอคอนประเภท + ป้ายสถานะใต้ชื่อเครื่อง · 2.12.1: พี่สั่งเอาการ์ดสรุปออกจากหน้านี้
        $this->assertStringContainsString('class="mf-page-hero"', $html);
        $this->assertStringContainsString('ของกองบริการ ทั้งหมด 6&nbsp;รายการ', $html);
        $this->assertStringNotContainsString('class="mf-kpi', $html, 'ไม่มีการ์ดสรุปในหน้ารายการสินทรัพย์');
        $this->assertStringNotContainsString('invKpis', $html);
        $this->assertStringContainsString('fa-desktop', $html);
        $this->assertStringContainsString('data-export="เครื่องทดสอบ"', $html);

        $super = $this->makeUser(['user', 'admin', 'superadmin', 'SV']);
        $superHtml = $this->actingAs($super)->get('/inventorys_index')->getContent();
        $this->assertSame(1, substr_count($superHtml, 'href="' . route('inventory_import.index') . '"'), 'นำเข้าไฟล์มีที่เดียว: ปุ่มในหน้ารายการ (ไม่มีในแถบข้าง)');
        $this->assertStringNotContainsString('<li class="nav-header">นำเข้าข้อมูล</li>', $superHtml);
        $this->assertStringContainsString('class="btn btn-primary"><i class="fas fa-file-import" aria-hidden="true"></i> นำเข้าไฟล์</a>', $superHtml, '2.12.3: ปุ่มหลักสีเด่น');
    }
}
