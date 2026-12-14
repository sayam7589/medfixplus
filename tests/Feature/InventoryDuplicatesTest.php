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

    public function test_groups_by_serial_mac_and_rtaf_transitively(): void
    {
        $a = $this->inv(['inv_name' => 'PC-A', 'inv_serial_number' => 'SN-111', 'inv_mac_address' => 'AA-BB-CC-00-00-01']);
        $b = $this->inv(['inv_name' => 'PC-B', 'inv_serial_number' => 'sn 111', 'inv_mac_address' => 'AA-BB-CC-00-00-02']);
        $c = $this->inv(['inv_name' => 'PC-C', 'inv_serial_number' => 'SN-333', 'inv_mac_address' => 'aabbcc000002']);   // MAC ตรงกับ B → กลุ่มเดียวกัน
        $d = $this->inv(['inv_name' => 'PC-D', 'inv_serial_number' => 'SN-444', 'inv_rtaf_serial' => '7021358455494']);
        $e = $this->inv(['inv_name' => 'PC-E', 'inv_serial_number' => 'SN-555', 'inv_rtaf_serial' => '7021-358-455494']);
        $this->inv(['inv_name' => 'PC-F', 'inv_serial_number' => 'SN-666']);

        $groups = InventoryDuplicates::groups();
        $ids = array_map(fn ($g) => array_map(fn ($m) => $m->id, $g['members']), $groups);

        $this->assertSame([[$a->id, $b->id, $c->id], [$d->id, $e->id]], $ids);
        $this->assertEqualsCanonicalizing([['Serial', 'SN111'], ['MAC', 'AA-BB-CC-00-00-02']], $groups[0]['shared']);
        $this->assertSame([['เลขครุภัณฑ์', '7021358455494']], $groups[1]['shared']);
    }

    public function test_generic_values_do_not_make_duplicates(): void
    {
        foreach (['ไม่มี', '-', 'To Be Filled By O.E.M.', '000000'] as $i => $serial) {
            $this->inv(['inv_name' => "PC-$i", 'inv_serial_number' => $serial, 'inv_mac_address' => '02-50-41-00-00-01 / 00-00-00-00-00-00', 'inv_rtaf_serial' => '-']);
            $this->inv(['inv_name' => "PC-x$i", 'inv_serial_number' => $serial, 'inv_mac_address' => '02-50-41-00-00-01', 'inv_rtaf_serial' => '-']);
        }
        $this->assertSame([], InventoryDuplicates::groups());
    }

    public function test_page_lists_groups_with_highlight_and_filter(): void
    {
        $a = $this->inv(['inv_name' => 'PC-A', 'inv_serial_number' => 'SN-111']);
        $this->inv(['inv_name' => 'PC-B', 'inv_serial_number' => 'SN-111']);
        $this->inv(['inv_name' => 'PC-C', 'inv_serial_number' => 'SN-C', 'inv_mac_address' => 'AA-BB-CC-00-00-09']);
        $this->inv(['inv_name' => 'PC-D', 'inv_serial_number' => 'SN-D', 'inv_mac_address' => 'AA-BB-CC-00-00-09']);

        $html = $this->actingAs($this->super)->get('/inventory_duplicates')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'data-dup-group='));
        $this->assertStringContainsString('<span class="hit">SN-111</span>', $html);
        $this->assertStringContainsString('class="mf-page-hero', $html);
        $this->assertStringContainsString('href="/inventorys/' . $a->id . '/edit"', $html);

        $mac = $this->actingAs($this->super)->get('/inventory_duplicates?by=MAC')->assertOk()->getContent();
        $this->assertSame(1, substr_count($mac, 'data-dup-group='));
        $this->assertStringContainsString('PC-C', $mac);
        $this->assertStringNotContainsString('PC-A', $mac);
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
