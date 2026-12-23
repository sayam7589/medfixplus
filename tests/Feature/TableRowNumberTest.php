<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * 2.15.19 — คอลัมน์ "ลำดับ" ทุกตารางเป็นเลขเรียง 1, 2, 3 … ไม่ใช่ id ในฐานข้อมูล (พี่ขอ)
 * ฝั่งเซิร์ฟเวอร์ส่งเลขเรียงมาแล้ว + partials/table-rownum นับใหม่ตามที่เห็นบนจอหลังค้นหา/กรอง/เรียง
 */
class TableRowNumberTest extends TestCase
{
    use MedfixDatabase;

    private Department $dep;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMedfixDatabase();
        $this->dep = $this->makeDepartment('AAA', ['gong' => 'กองทดสอบ', 'panag' => 'แผนก ก']);
        $this->admin = $this->makeUser(['user', 'admin', 'superadmin', 'AAA']);
        // id กระโดด: ถ้าหน้าไหนยังแสดง id จะเห็นเลขหลักร้อย
        foreach ([701, 705, 733] as $id) {
            DB::table('inventory_brand')->insert(['id' => $id, 'brand_name' => "ยี่ห้อ $id"]);
            DB::table('issue')->insert(['id' => $id, 'issue_name' => "ปัญหา $id", 'issue_detail' => '-', 'inv_type' => 0]);
            DB::table('solving')->insert(['id' => $id, 'solving_title' => "วิธี $id"]);
        }
    }

    /** @return array<int, array{0:string,1:string}> [ข้อความที่แสดง, data-order] ของคอลัมน์ลำดับ */
    private function rowNumbers(string $html, int $col = 0): array
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
        $xp = new \DOMXPath($dom);
        $this->assertSame(1, $xp->query('//table[@id="example1"]/thead//th[contains(concat(" ", @class, " "), " mf-rownum ")]')->length, 'หัวคอลัมน์ต้องมี mf-rownum');
        $out = [];
        foreach ($xp->query('//table[@id="example1"]/tbody/tr') as $tr) {
            $td = $xp->query('./td', $tr)->item($col);
            $out[] = [trim($td->textContent), $td->getAttribute('data-order')];
        }

        return $out;
    }

    private function assertRunning(string $html, int $min, string $page, int $col = 0): void
    {
        $rows = $this->rowNumbers($html, $col);
        $this->assertGreaterThanOrEqual($min, count($rows), $page);
        $this->assertSame(array_map('strval', range(1, count($rows))), array_column($rows, 0), "$page: ลำดับต้องเป็น 1..n");
        $this->assertStringContainsString("preDraw.dt.mfRownum", $html, "$page: ต้องมีตัวนับใหม่ตามตัวกรอง");
    }

    public function test_master_data_tables_show_running_numbers_not_ids(): void
    {
        $this->makeDepartment('NOGONG', ['gong' => '', 'panag' => 'แถวที่ไม่แสดง']); // ถูกข้าม → เลขต้องไม่กระโดด
        $this->makeDepartment('BBB', ['gong' => 'กองสอง', 'panag' => 'แผนก ข']);
        $this->makeProject('โครงการ ก');
        $this->makeProject('โครงการ ข');
        $this->makeUser(['user'], 'someone.else');

        foreach ([
            '/inventory_brands_create' => 3, '/problem_issue_create' => 3, '/problem_solving_create' => 3,
            '/department.create' => 2, '/projects_index' => 2, '/users/permission' => 2,
        ] as $url => $min) {
            $this->assertRunning($this->actingAs($this->admin)->get($url)->assertOk()->getContent(), $min, $url);
        }
        // การเรียงเดิมยังอิง id
        $rows = $this->rowNumbers($this->actingAs($this->admin)->get('/inventory_brands_create')->getContent());
        $this->assertSame('733', end($rows)[1]);
        $this->assertSame((string) count($rows), end($rows)[0]);
    }

    public function test_repair_list_search_page_and_asset_list_show_running_numbers(): void
    {
        $a = $this->makeInventory($this->dep, ['inv_name' => 'PC-1']);
        $b = $this->makeInventory($this->dep, ['inv_name' => 'PC-2']);
        foreach ([[901, $a], [955, $b]] as [$id, $inv]) {
            DB::table('medfix')->insert([
                'id' => $id, 'inv_id' => $inv->id, 'medfix_owner_prefix' => 1, 'medfix_owner_fname' => 'ผู้แจ้ง', 'medfix_owner_lname' => 'สมมติ',
                'medfix_user_id' => $this->admin->id, 'medfix_user_org' => $this->dep->id, 'medfix_detail' => 'เปิดไม่ติด', 'medfix_tel' => '0000', 'medfix_pic' => 0,
                'medfix_ticket_date' => now(), 'medfix_technician_user_id' => $this->admin->id, 'issue_id' => 1, 'solving_id' => 1, 'medfix_status' => 0,
                'medfix_technician_comment' => 0, 'medfix_upgrade_equipment' => 1, 'medfix_upgrade_detail' => 0, 'medfix_date' => now(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->assertRunning($this->actingAs($this->admin)->get('/medfix')->assertOk()->getContent(), 2, '/medfix');
        $this->assertRunning($this->actingAs($this->admin)->post('/inventory_search', ['dep' => 'กองทดสอบ'])->assertOk()->getContent(), 2, '/inventory_search');
        $this->assertRunning($this->actingAs($this->admin)->get('/inventorys')->assertOk()->getContent(), 2, '/inventorys', 1);
    }

    /** กันหน้าใหม่ในอนาคตเอา id มาแสดงในตารางอีก */
    public function test_no_view_prints_raw_id_as_table_cell(): void
    {
        foreach (\Illuminate\Support\Facades\File::allFiles(resource_path('views')) as $f) {
            $this->assertDoesNotMatchRegularExpression('/<td[^>]*>\s*\{\{\s*\$\w+->id\s*\}\}\s*<\/td>/', $f->getContents(), $f->getRelativePathname());
        }
    }
}
