<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Support\InventoryTypeCatalog;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * อุซางิ — จัดกลุ่มประเภทสินทรัพย์ 3 กลุ่ม + ช่องจากไฟล์สำรวจ (2026-12-04)
 */
class InventoryTypeGroupingTest extends TestCase
{
    use MedfixDatabase;

    private function storePayload(array $override = []): array
    {
        return array_merge([
            'project_id' => $this->makeProject(),
            'inv_type' => $this->typeId('เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน'),
            'inv_brand' => 1,
            'inv_model' => 'M-1',
            'inv_rtaf_serial' => 'RTAF-' . uniqid(),
            'inv_serial_number' => 'SN-' . uniqid(),
            'inv_name' => 'PC-TEST',
            'rec_organize' => (string) $this->dep->id,
        ], $override);
    }

    private $dep;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dep = $this->makeDepartment('AAA');
    }

    public function test_catalog_has_14_plus_10_plus_other_and_fixed_spelling(): void
    {
        $this->assertSame(14, DB::table('inventory_type')->where('type_group', 1)->where('is_active', 1)->count());
        $this->assertSame(10, DB::table('inventory_type')->where('type_group', 2)->where('is_active', 1)->count());
        $this->assertSame(1, DB::table('inventory_type')->where('type_group', 3)->where('type_name', InventoryTypeCatalog::OTHER_TYPE)->count());

        $names = DB::table('inventory_type')->pluck('type_name')->implode('|');
        $this->assertStringContainsString('เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับงานสำนักงาน', $names);
        $this->assertStringContainsString('คอมพิวเตอร์แท็บเล็ต', $names);
        $this->assertStringNotContainsString('โน้ตบุ๊ค', $names);
        $this->assertStringNotContainsString('เเ', $names); // "แ" ต้องเป็นตัวเดียว
    }

    public function test_create_form_shows_groups_and_hides_legacy_types(): void
    {
        $this->legacyType('Desktop', true);
        $admin = $this->makeUser(['user', 'admin', 'AAA']);

        $html = $this->actingAs($admin)->get('/inventorys_create')->assertOk()->getContent();
        $this->assertStringContainsString('label="อุปกรณ์สาย สอ. 14 รายการ"', $html);
        $this->assertStringContainsString('data-computer="1"', $html);
        $this->assertStringContainsString('id="inv_type_other"', $html);
        $this->assertStringContainsString('ความจุ RAM (GB)', $html);
        $this->assertStringNotContainsString('>Desktop</option>', $html);
    }

    public function test_store_with_other_type_requires_text(): void
    {
        $admin = $this->makeUser(['user', 'admin', 'AAA']);
        $other = $this->typeId(InventoryTypeCatalog::OTHER_TYPE);

        $this->actingAs($admin)->post('/inventorys_store', $this->storePayload(['inv_type' => $other]))
            ->assertSessionHasErrors('inv_type_other');

        $this->actingAs($admin)->post('/inventorys_store', $this->storePayload([
            'inv_type' => $other, 'inv_type_other' => 'เครื่องสำรองไฟ', 'inv_name' => 'UPS-1',
        ]))->assertSessionHasNoErrors();
        $inv = Inventory::where('inv_name', 'UPS-1')->firstOrFail();
        $this->assertSame('อื่นๆ: เครื่องสำรองไฟ', $inv->type_label);
    }

    public function test_other_text_is_dropped_when_type_is_not_other(): void
    {
        $admin = $this->makeUser(['user', 'admin', 'AAA']);
        $this->actingAs($admin)->post('/inventorys_store', $this->storePayload([
            'inv_type_other' => 'ไม่ควรถูกเก็บ', 'inv_name' => 'PC-X',
        ]))->assertSessionHasNoErrors();
        $this->assertNull(Inventory::where('inv_name', 'PC-X')->value('inv_type_other'));
    }

    public function test_new_survey_fields_saved_and_phone_keeps_leading_zero(): void
    {
        $admin = $this->makeUser(['user', 'admin', 'AAA']);
        $this->actingAs($admin)->post('/inventorys_store', $this->storePayload([
            'inv_name' => 'PC-NET', 'inv_network' => 'ภายใน ทอ.', 'inv_usage_type' => 'ห้องตรวจ + ระบบคิว',
            'rec_personal_tel' => '081-234-5678', 'rec_org_tel' => '02-534-1234 ต่อ 123',
        ]))->assertSessionHasNoErrors();

        $inv = Inventory::where('inv_name', 'PC-NET')->firstOrFail();
        $this->assertSame('ภายใน ทอ.', $inv->inv_network);
        $this->assertSame('ห้องตรวจ + ระบบคิว', $inv->inv_usage_type);
        $this->assertSame('081-234-5678', $inv->rec_personal_tel);
        $this->assertSame('02-534-1234 ต่อ 123', $inv->rec_org_tel);
    }

    public function test_network_must_be_one_of_the_list(): void
    {
        $admin = $this->makeUser(['user', 'admin', 'AAA']);
        $this->actingAs($admin)->post('/inventorys_store', $this->storePayload(['inv_network' => 'อินเทอร์เน็ตบ้าน']))
            ->assertSessionHasErrors('inv_network');
    }

    public function test_store_rejects_legacy_type(): void
    {
        $desktop = $this->legacyType('Desktop', true);
        $admin = $this->makeUser(['user', 'admin', 'AAA']);
        $this->actingAs($admin)->post('/inventorys_store', $this->storePayload(['inv_type' => $desktop]))
            ->assertSessionHasErrors('inv_type');
    }

    public function test_edit_keeps_current_legacy_type_selectable(): void
    {
        $desktop = $this->legacyType('Desktop', true);
        $inv = $this->makeInventory($this->dep, ['inv_type' => $desktop]);
        $admin = $this->makeUser(['user', 'admin', 'AAA']);

        $html = $this->actingAs($admin)->get('/inventorys/' . $inv->id . '/edit')->assertOk()->getContent();
        $this->assertStringContainsString('ประเภทเดิม (รอจัดกลุ่ม)', $html);

        $this->actingAs($admin)->put('/inventorys/' . $inv->id, [
            'project_id' => $inv->project_id, 'inv_type' => $desktop, 'inv_name' => 'ยังเป็น Desktop', 'rec_organize' => (string) $this->dep->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame($desktop, (int) $inv->fresh()->inv_type);
    }

    public function test_index_shows_other_label_and_new_columns(): void
    {
        $this->makeInventory($this->dep, [
            'inv_type' => $this->typeId(InventoryTypeCatalog::OTHER_TYPE), 'inv_type_other' => 'Monitor',
            'inv_network' => 'ภายนอก ทอ.', 'inv_usage_type' => 'หอผู้ป่วย',
        ]);
        $admin = $this->makeUser(['user', 'admin', 'AAA']);

        $this->actingAs($admin)->get('/inventorys_index')->assertOk()
            ->assertSee('อื่นๆ: Monitor')->assertSee('ภายนอก ทอ.')->assertSee('หอผู้ป่วย');
    }

    public function test_cpu_tier_suggestions(): void
    {
        $this->assertSame('เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน', InventoryTypeCatalog::suggest('Desktop', 'Intel Core i3-10100')['type']);
        $this->assertSame('เครื่องคอมพิวเตอร์ สำหรับงานประมวลผล แบบที่ 1', InventoryTypeCatalog::suggest('Desktop', 'Core i5-12400')['type']);
        $this->assertSame('เครื่องคอมพิวเตอร์ สำหรับงานประมวลผล แบบที่ 2', InventoryTypeCatalog::suggest('Desktop', 'Ryzen 7 5700G')['type']);
        $this->assertSame('เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับงานประมวลผล', InventoryTypeCatalog::suggest('Labtop', 'i5-1135G7')['type']);
        $this->assertSame(['อื่นๆ (ระบุ)', 'Desktop'], array_values(array_slice(InventoryTypeCatalog::suggest('Desktop', ''), 0, 2)));
        $this->assertSame('Printer', InventoryTypeCatalog::suggest('Printer', null)['other']);
        $this->assertSame('เครื่องพิมพ์ Multifunction ชนิดเลเซอร์ หรือชนิด LED ขาวดำ', InventoryTypeCatalog::suggest('Printer', null, 'HP LaserJet MFP M135a')['type']);
        $this->assertSame('เครื่องพิมพ์แบบฉีดหมึกพร้อมติดตั้งถังหมึกพิมพ์ (Ink Tank Printer)', InventoryTypeCatalog::suggest('Printer', null, 'Epson L3210')['type']);
        $this->assertSame('เครื่องมัลติมีเดียโปรเจคเตอร์', InventoryTypeCatalog::suggest('Projector', null)['type']);
        $this->assertSame('Camera', InventoryTypeCatalog::suggest('Camera', null)['other']);
        $this->assertSame('Monitor', InventoryTypeCatalog::suggest('Monitor', null)['other']);
    }

    public function test_regroup_is_superadmin_only(): void
    {
        $admin = $this->makeUser(['user', 'admin', 'AAA']);
        $this->actingAs($admin)->get('/inventory_types/regroup')->assertRedirect(route('users.notpermission'));
        $this->actingAs($admin)->post('/inventory_types/regroup', ['keys' => ['x']])->assertRedirect(route('users.notpermission'));
    }

    public function test_regroup_preview_and_apply_only_chosen_groups(): void
    {
        $desktop = $this->legacyType('Desktop', true);
        $printer = $this->legacyType('Printer');
        $monitor = $this->legacyType('Monitor');
        $pcI3 = $this->makeInventory($this->dep, ['inv_type' => $desktop, 'inv_cpu' => 'Core i3-9100']);
        $pcI7 = $this->makeInventory($this->dep, ['inv_type' => $desktop, 'inv_cpu' => 'Core i7-12700']);
        $pcUnknown = $this->makeInventory($this->dep, ['inv_type' => $desktop, 'inv_cpu' => '']);
        $prn = $this->makeInventory($this->dep, ['inv_type' => $printer]);
        $mon = $this->makeInventory($this->dep, ['inv_type' => $monitor]);
        $sa = $this->makeUser(['user', 'admin', 'superadmin']);

        $this->actingAs($sa)->get('/inventory_types/regroup')->assertOk()
            ->assertSee('เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน')->assertSee('อื่นๆ: Monitor')
            ->assertSee('อื่นๆ: Printer')->assertSee('อื่นๆ: Desktop');

        $office = $this->typeId('เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน');
        $other = $this->typeId(InventoryTypeCatalog::OTHER_TYPE);
        $this->actingAs($sa)->post('/inventory_types/regroup', [
            'keys' => ["{$desktop}|{$office}|", "{$monitor}|{$other}|Monitor", '999|1|ปลอม'],
        ])->assertRedirect(route('inventory_types.regroup'));

        $this->assertSame($office, (int) $pcI3->fresh()->inv_type);
        $this->assertSame($desktop, (int) $pcI7->fresh()->inv_type, 'กลุ่มที่ไม่ได้ติ๊กต้องไม่ถูกย้าย');
        $this->assertSame($desktop, (int) $pcUnknown->fresh()->inv_type);
        $this->assertSame($printer, (int) $prn->fresh()->inv_type);
        $this->assertSame($other, (int) $mon->fresh()->inv_type);
        $this->assertSame('Monitor', $mon->fresh()->inv_type_other);
    }

    public function test_regroup_menu_only_for_superadmin(): void
    {
        // 2.9.1: เมนูแสดงเมื่อยังมีสินทรัพย์ประเภทเดิม — ใส่ไว้ 1 เครื่องให้เทสต์เรื่องสิทธิ์ได้
        $this->makeInventory($this->dep, ['inv_type' => $this->legacyType('Desktop', true)]);
        $admin = $this->makeUser(['user', 'admin', 'AAA']);
        $sa = $this->makeUser(['user', 'admin', 'superadmin']);
        $this->actingAs($admin)->get('/dashboard')->assertDontSee('จัดกลุ่มประเภทสินทรัพย์');
        $this->actingAs($sa)->get('/dashboard')->assertSee('จัดกลุ่มประเภทสินทรัพย์');
    }

    /** คุริมันจู — ข้อความ "อื่นๆ" ที่ผู้ใช้พิมพ์เองต้องถูก escape ทุกหน้าที่แสดง */
    public function test_other_text_is_escaped_everywhere(): void
    {
        $payload = '<script>alert(1)</script>';
        $inv = $this->makeInventory($this->dep, [
            'inv_type' => $this->typeId(InventoryTypeCatalog::OTHER_TYPE), 'inv_type_other' => $payload,
        ]);
        $admin = $this->makeUser(['user', 'admin', 'AAA']);

        foreach (['/inventorys_index', '/inventorys/' . $inv->id . '/edit', '/inventory/' . $inv->id] as $url) {
            $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString($payload, $html, $url);
        }
    }
}
