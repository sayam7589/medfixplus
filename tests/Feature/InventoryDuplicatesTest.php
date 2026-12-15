<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Support\InventoryDuplicates;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/** 2.14.0 หน้าตรวจข้อมูลซ้ำ · ข้อมูลสมมติบน sqlite :memory: */
class InventoryDuplicatesTest extends TestCase
{
    use MedfixDatabase;

    private $dep;
    private $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMedfixDatabase();
        $this->dep = $this->makeDepartment('AAA');
        $this->super = $this->makeUser(['user', 'admin', 'superadmin', 'AAA']);
    }

    private function inv(array $a): Inventory
    {
        return $this->makeInventory($this->dep, $a + ['inv_mac_address' => null, 'inv_rtaf_serial' => 'X' . uniqid()]);
    }

    public function test_groups_by_serial_and_mac_transitively_but_not_rtaf(): void
    {
        $a = $this->inv(['inv_name' => 'PC-A', 'inv_serial_number' => 'SN-111', 'inv_mac_address' => 'AA-BB-CC-00-00-01']);
        $b = $this->inv(['inv_name' => 'PC-B', 'inv_serial_number' => 'sn 111', 'inv_mac_address' => 'AA-BB-CC-00-00-02']);
        $c = $this->inv(['inv_name' => 'PC-C', 'inv_serial_number' => 'SN-333', 'inv_mac_address' => 'aabbcc000002']);   // MAC ตรงกับ B → กลุ่มเดียวกัน
        // 2.14.2: เลขครุภัณฑ์ตรงกันไม่ถือว่าซ้ำ (บนข้อมูลจริงเป็นเลขชุดจัดซื้อที่หลายร้อยเครื่องใช้ร่วมกัน)
        $this->inv(['inv_name' => 'PC-D', 'inv_serial_number' => 'SN-444', 'inv_rtaf_serial' => '7021358455494']);
        $this->inv(['inv_name' => 'PC-E', 'inv_serial_number' => 'SN-555', 'inv_rtaf_serial' => '7021-358-455494']);
        $this->inv(['inv_name' => 'PC-F', 'inv_serial_number' => 'SN-666']);

        $groups = InventoryDuplicates::groups();
        $ids = array_map(fn ($g) => array_map(fn ($m) => $m->id, $g['members']), $groups);

        $this->assertSame([[$a->id, $b->id, $c->id]], $ids);
        $this->assertEqualsCanonicalizing([['Serial', 'SN111'], ['MAC', 'AA-BB-CC-00-00-02']], $groups[0]['shared']);
    }

    /** หลักตัดสินที่ตกลงกับพี่ (14 ธ.ค. 69) — ตรงกับชีตหลักฐานประชุม */
    public function test_verdict_rules(): void
    {
        $spec = ['inv_model' => 'Veriton M2640G', 'inv_cpu' => 'Intel Core i5', 'inv_cpu_clock' => '3.0', 'inv_ram' => 'DDR4',
            'inv_ram_speed' => '8', 'inv_storage_type' => 'HDD', 'inv_storage_size' => 1024, 'inv_os_version' => 'Windows 10 64 bit'];
        $verdictOf = function (array $x, array $y) use ($spec) {
            $m1 = $this->inv($x + $spec);
            $m2 = $this->inv($y + $spec);
            $g = collect(InventoryDuplicates::groups())->first(fn ($g) => collect($g['members'])->pluck('id')->contains($m1->id));
            $m1->delete();
            $m2->delete();

            return $g['verdict'] ?? null;
        };

        // 1) Serial ตรงกัน + สเปกต่าง ≤ 1 ช่อง → ซ้ำจริง (ตัวพิมพ์/ช่องว่าง/3.0 กับ 3 ถือว่าเท่ากัน)
        $this->assertSame('same', $verdictOf(['inv_serial_number' => 'UDV-0001'], ['inv_serial_number' => 'udv 0001', 'inv_model' => 'veriton  m2640g', 'inv_cpu_clock' => '3', 'inv_ram' => 'DDR3']));
        // 1b) Serial ตรงกัน แต่สเปกต่าง 2 ช่อง → ต้องตรวจ
        $this->assertSame('check', $verdictOf(['inv_serial_number' => 'UDV0002'], ['inv_serial_number' => 'UDV0002', 'inv_ram' => 'DDR3', 'inv_ram_speed' => '4']));
        // 2) MAC ตรงกัน แต่ Serial คนละค่า → คนละเครื่อง
        $this->assertSame('diff', $verdictOf(['inv_serial_number' => 'SER-AAAA', 'inv_mac_address' => 'AA-00-00-00-00-01'], ['inv_serial_number' => 'SER-BBBB', 'inv_mac_address' => 'AA-00-00-00-00-01']));
        // 3) MAC ตรงกัน ไม่มี Serial สเปกต่าง ≥ 2 → คนละเครื่อง
        $this->assertSame('diff', $verdictOf(['inv_serial_number' => '-', 'inv_mac_address' => 'AA-00-00-00-00-02'],
            ['inv_serial_number' => '', 'inv_mac_address' => 'AA-00-00-00-00-02', 'inv_cpu' => 'AMD Ryzen 3', 'inv_ram' => 'DDR3']));
        // 4) MAC ตรงกัน ไม่มี Serial สเปกตรงกันทุกช่อง (≥ 5 ช่อง) → ซ้ำจริง · "-" ไม่นับ
        $this->assertSame('same', $verdictOf(['inv_serial_number' => '-', 'inv_mac_address' => 'AA-00-00-00-00-03', 'inv_os_version' => '-'],
            ['inv_serial_number' => '-', 'inv_mac_address' => 'AA-00-00-00-00-03']));
        // 4b) MAC ตรงกัน สเปกเทียบได้น้อยกว่า 5 ช่อง → ต้องตรวจ
        $few = ['inv_model' => '-', 'inv_cpu' => null, 'inv_cpu_clock' => null, 'inv_ram' => null, 'inv_ram_speed' => null, 'inv_storage_type' => null];
        $this->assertSame('check', $verdictOf(['inv_serial_number' => '-', 'inv_mac_address' => 'AA-00-00-00-00-04'] + $few,
            ['inv_serial_number' => '-', 'inv_mac_address' => 'AA-00-00-00-00-04'] + $few));
    }

    /** 2.14.3 — เคสจากข้อมูลจริงที่หน้าเว็บนับไม่ตรงกับชีตหลักฐานประชุม (65/139 แทน 68/145) */
    public function test_serial_with_thai_mark_or_note_still_matches_and_other_type_counts(): void
    {
        $a = $this->inv(['inv_name' => 'SK-FL5-25', 'inv_serial_number' => "\u{0E4A}UDVMSST025D00161226070"]);
        $b = $this->inv(['inv_name' => 'dc-4', 'inv_serial_number' => 'UDVMSST025D00161226070']);
        $c = $this->inv(['inv_name' => 'opd-counter7', 'inv_serial_number' => 'UDVMSST025D00161226074 (เครื่องสำรอง)']);
        $d = $this->inv(['inv_name' => 'SK-FL3-35', 'inv_serial_number' => 'UDVMSST025D00161226074']);
        $this->inv(['inv_name' => 'x1', 'inv_serial_number' => 'ไม่มีS/N']);
        $this->inv(['inv_name' => 'x2', 'inv_serial_number' => 'ไม่มีS/N']);

        $ids = array_map(fn ($g) => array_map(fn ($m) => $m->id, $g['members']), InventoryDuplicates::groups());
        $this->assertEqualsCanonicalizing([[$a->id, $b->id], [$c->id, $d->id]], $ids);

        // "อื่นๆ: Desktop" เป็นค่าประเภทที่นับเทียบ (มีแค่ "อื่นๆ" ตรงตัวที่ไม่นับ) → ประเภทต่าง + RAM ต่าง = คนละเครื่อง
        $other = (int) \Illuminate\Support\Facades\DB::table('inventory_type')->where('type_group', \App\Support\InventoryTypeCatalog::GROUP_OTHER)->value('id');
        $this->assertGreaterThan(0, $other);
        $spec = ['inv_serial_number' => '-', 'inv_mac_address' => 'AA-00-00-00-00-21', 'inv_cpu_clock' => '3.4', 'inv_ram_speed' => '4', 'inv_storage_type' => 'HDD', 'inv_storage_size' => 1024];
        $x = $this->inv($spec + ['inv_type' => $other, 'inv_type_other' => 'Desktop', 'inv_ram' => 'DDR4']);
        $y = $this->inv($spec + ['inv_ram' => 'DDR3']);
        $this->assertNotSame($x->type_label, $y->type_label);
        $g = collect(InventoryDuplicates::groups())->first(fn ($g) => collect($g['members'])->pluck('id')->contains($x->id));
        $this->assertSame('diff', $g['verdict']);
    }

    public function test_groups_sorted_same_then_check_then_diff(): void
    {
        $this->inv(['inv_name' => 'D1', 'inv_serial_number' => 'SER-1111', 'inv_mac_address' => 'AA-00-00-00-00-11']);
        $this->inv(['inv_name' => 'D2', 'inv_serial_number' => 'SER-2222', 'inv_mac_address' => 'AA-00-00-00-00-11']);
        $this->inv(['inv_name' => 'S1', 'inv_serial_number' => 'SAME-1']);
        $this->inv(['inv_name' => 'S2', 'inv_serial_number' => 'SAME-1']);

        $this->assertSame(['same', 'diff'], array_column(InventoryDuplicates::groups(), 'verdict'));
    }

    public function test_generic_values_do_not_make_duplicates(): void
    {
        foreach (['ไม่มี', '-', 'To Be Filled By O.E.M.', '000000'] as $i => $serial) {
            $this->inv(['inv_name' => "PC-$i", 'inv_serial_number' => $serial, 'inv_mac_address' => '02-50-41-00-00-01 / 00-00-00-00-00-00', 'inv_rtaf_serial' => '-']);
            $this->inv(['inv_name' => "PC-x$i", 'inv_serial_number' => $serial, 'inv_mac_address' => '02-50-41-00-00-01', 'inv_rtaf_serial' => '-']);
        }
        $this->assertSame([], InventoryDuplicates::groups());
    }

    public function test_page_lists_groups_with_verdict_compare_and_filter(): void
    {
        $a = $this->inv(['inv_name' => 'PC-A', 'inv_serial_number' => 'SN-111']);
        $this->inv(['inv_name' => 'PC-B', 'inv_serial_number' => 'SN-111']);
        $this->inv(['inv_name' => 'PC-C', 'inv_serial_number' => 'SN-CCCC', 'inv_mac_address' => 'AA-BB-CC-00-00-09']);
        $this->inv(['inv_name' => 'PC-D', 'inv_serial_number' => 'SN-DDDD', 'inv_mac_address' => 'AA-BB-CC-00-00-09']);

        $html = $this->actingAs($this->super)->get('/inventory_duplicates')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'data-dup-group='));
        $this->assertStringContainsString('<span class="hit">SN-111</span>', $html);
        $this->assertStringContainsString('class="mf-page-hero', $html);
        $this->assertStringContainsString('href="/inventorys/' . $a->id . '/edit"', $html);
        $this->assertStringContainsString('<details class="mf-dup-group is-same"', $html, 'กลุ่มย่อไว้ ให้กดดูทีละกลุ่ม');
        $this->assertStringContainsString('ซ้ำจริง (เครื่องเดียวกัน) (1)', $html);
        $this->assertStringNotContainsString('mf-kpi-row', $html, '2.14.4: เอาการ์ดสรุปออก เหลือปุ่มกรองที่มีจำนวนอยู่แล้ว');
        // 2.14.7: แถบกรอง รายการกลุ่ม และคำอธิบายสีอยู่ในการ์ดเดียวกัน
        $card = strpos($html, '<div class="card mf-dup-card">');
        $this->assertNotFalse($card);
        $this->assertLessThan(strpos($html, 'class="mf-dup-tabs"'), $card);
        $this->assertLessThan(strpos($html, '<details class="mf-dup-group'), strpos($html, '<div class="mf-dup-list">'));
        $this->assertLessThan(strpos($html, '<div class="card-footer"><i class="fas fa-info-circle'), strpos($html, 'id="dupNone"'));
        $this->assertStringContainsString('คนละเครื่อง (ข้อมูลกรอกผิด) (1)', $html);
        $this->assertLessThan(strpos($html, 'PC-C'), strpos($html, 'PC-A'), 'กลุ่มซ้ำจริงต้องขึ้นก่อน');

        $diff = $this->actingAs($this->super)->get('/inventory_duplicates?v=diff')->assertOk()->getContent();
        $this->assertSame(1, substr_count($diff, 'data-dup-group='));
        $this->assertStringContainsString('PC-C', $diff);
        $this->assertStringNotContainsString('PC-A', $diff);
        $this->assertStringContainsString('Serial ไม่ตรงกัน', $diff);

        // ค่า v แปลก ๆ = ทั้งหมด
        $odd = $this->actingAs($this->super)->get('/inventory_duplicates?v=%3Cscript%3Ex')->assertOk()->getContent();
        $this->assertSame(2, substr_count($odd, 'data-dup-group='));
        $this->assertStringNotContainsString('<script>x', $odd);
    }

    public function test_delete_from_page_returns_to_page_and_group_disappears(): void
    {
        $this->inv(['inv_name' => 'PC-A', 'inv_serial_number' => 'SN-111']);
        $b = $this->inv(['inv_name' => 'PC-B', 'inv_serial_number' => 'SN-111']);

        $this->actingAs($this->super)->delete("/inventorys/{$b->id}", ['back' => 'duplicates'])
            ->assertRedirect(route('inventory_duplicates.index'));
        $this->actingAs($this->super)->get('/inventory_duplicates')->assertSee('ไม่พบสินทรัพย์ที่ Serial');

        // ค่า back อื่นไม่เปลี่ยนปลายทาง (กัน open redirect)
        $c = $this->inv(['inv_name' => 'PC-C', 'inv_serial_number' => 'SN-777']);
        $this->actingAs($this->super)->delete("/inventorys/{$c->id}", ['back' => 'https://evil.example'])
            ->assertRedirect(route('inventorys.index'));
    }

    public function test_superadmin_only_and_menu(): void
    {
        $admin = $this->makeUser(['user', 'admin', 'AAA']);
        $this->actingAs($admin)->get('/inventory_duplicates')->assertRedirect(route('users.notpermission'));
        $this->actingAs($admin)->get('/dashboard')->assertDontSee('ตรวจข้อมูลซ้ำ');
        $this->actingAs($this->super)->get('/dashboard')->assertSee('href="/inventory_duplicates"', false);
    }
}
