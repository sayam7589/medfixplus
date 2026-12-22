<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Medfix;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * อุซางิ — บั๊กหน้าแดชบอร์ด (2026-12-08)
 * - กราฟสถิติการซ่อมแสดงแค่เดือนที่มีข้อมูล ไม่มีปี และช่องเลือกไม่ตรงกับกราฟ
 * - ปัญหาที่พบบ่อยโชว์ปัญหาที่ได้ 0 ครั้ง / % หาร 0 / donut % ไม่ตรงตาราง
 * - ตัวเลข KPI ไม่มีคอมมา, ปีในตัวกรองเป็น ค.ศ.
 */
class DashboardTest extends TestCase
{
    use MedfixDatabase;

    protected $dep;
    protected User $admin;
    protected Inventory $inv;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 12, 8, 10, 0, 0));
        $this->dep = $this->makeDepartment('SV', ['gong' => 'กองบริการ']);
        $this->admin = $this->makeUser(['user', 'admin', 'SV']);
        $this->inv = $this->makeInventory($this->dep);
        DB::table('issue')->insert([
            ['id' => 2, 'issue_name' => 'Windows boot ไม่ขึ้น', 'issue_detail' => '-', 'inv_type' => 1],
            ['id' => 3, 'issue_name' => 'Windows update ค้าง', 'issue_detail' => '-', 'inv_type' => 1],
            ['id' => 4, 'issue_name' => 'ไม่ได้ใช้เลย', 'issue_detail' => '-', 'inv_type' => 1],
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function repair(string $date, int $status = 0, int $issue = 1, ?Inventory $inv = null): void
    {
        $inv ??= $this->inv;
        Medfix::create([
            'inv_id' => $inv->id,
            'medfix_owner_prefix' => 1,
            'medfix_owner_fname' => 'ผู้แจ้ง',
            'medfix_owner_lname' => 'สมมติ',
            'medfix_user_id' => $this->admin->id,
            'medfix_user_org' => $inv->rec_organize,
            'medfix_detail' => 'ทดสอบ',
            'medfix_tel' => '0000',
            'medfix_pic' => 0,
            'medfix_ticket_date' => $date,
            'medfix_technician_user_id' => $this->admin->id,
            'issue_id' => $issue,
            'solving_id' => 1,
            'medfix_technician_comment' => 0,
            'medfix_upgrade_equipment' => 1,
            'medfix_upgrade_detail' => 0,
            'medfix_status' => $status,
            'medfix_date' => $date,
        ]);
    }

    public function test_filter_fills_every_month_with_buddhist_year_labels(): void
    {
        $this->repair('2026-08-15 09:00:00');
        $this->repair('2026-08-20 09:00:00', 1, 2);
        $this->repair('2025-12-01 09:00:00');

        $json = $this->actingAs($this->admin)
            ->getJson('/dashboard/repairs/filter?start_month=11&start_year=2025&end_month=2&end_year=2026')
            ->assertOk()->json();
        $this->assertSame(['พ.ย. 68', 'ธ.ค. 68', 'ม.ค. 69', 'ก.พ. 69'], $json['labels']);
        $this->assertSame([0, 1, 0, 0], $json['data']);
        $this->assertSame(1, $json['total']);

        $year = $this->actingAs($this->admin)
            ->getJson('/dashboard/repairs/filter?start_month=1&start_year=2026&end_month=12&end_year=2026')
            ->json();
        $this->assertCount(12, $year['labels']);
        $this->assertSame(2, $year['data'][7]); // ส.ค. 69
        $this->assertSame('ส.ค. 69', $year['labels'][7]);
    }

    public function test_filter_rejects_reversed_or_too_long_range_with_thai_message(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/dashboard/repairs/filter?start_month=5&start_year=2026&end_month=1&end_year=2026')
            ->assertStatus(422)->assertJsonPath('message', 'เดือนเริ่มต้นต้องไม่อยู่หลังเดือนสิ้นสุด');
        $this->actingAs($this->admin)
            ->getJson('/dashboard/repairs/filter?start_month=1&start_year=2000&end_month=1&end_year=2026')
            ->assertStatus(422)->assertJsonPath('message', 'เลือกช่วงได้ไม่เกิน 60 เดือน');
        $this->actingAs($this->admin)
            ->getJson('/dashboard/repairs/filter?start_month=13&start_year=2026&end_month=1&end_year=2026')
            ->assertStatus(422);
    }

    public function test_dashboard_line_chart_defaults_match_selects(): void
    {
        $this->repair('2026-08-15 09:00:00');
        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();

        // ค่าเริ่มต้น 12 เดือนล่าสุด: ม.ค. 69 – ธ.ค. 69 และช่องเลือกตั้งตรงกัน
        $this->assertMatchesRegularExpression('/id="startMonth".*?<option value="1" selected/s', $html);
        $this->assertMatchesRegularExpression('/id="startYear".*?<option value="2026" selected>2569</s', $html);
        $this->assertMatchesRegularExpression('/id="endMonth".*?<option value="12" selected/s', $html);
        // ปีแสดงเป็น พ.ศ. และไม่มีปีอนาคต
        $this->assertStringContainsString('>2565</option>', $html);
        $this->assertStringNotContainsString('>2570</option>', $html);
        $this->assertStringNotContainsString('>2027</option>', $html);
        // label ของกราฟเริ่มต้นมีปี
        $this->assertStringContainsString(trim(json_encode('ม.ค. 69'), '"'), $html);
        $this->assertStringContainsString(trim(json_encode('ส.ค. 69'), '"'), $html);
        $this->assertMatchesRegularExpression('/id="repairTotal">1</', $html);
    }

    /** 2.15.18 — ช่องเลือกเดือน/ปีชิดซ้าย: ถ้าจัดกึ่งกลาง รายการที่กางลงมาจะเยื้องจากค่าในช่อง (พี่เจอ) */
    public function test_repair_filter_selects_are_left_aligned_so_popup_matches(): void
    {
        $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/\.filter-inline select\.form-control \{(.*?)\n\}/s', $html, $m));
        $this->assertStringContainsString('text-align: left', $m[1]);
        $this->assertStringContainsString('appearance: none', $m[1], 'ลูกศรของธีม ไม่ใช่ลูกศรของเบราว์เซอร์');
        $this->assertDoesNotMatchRegularExpression('/select[^{}]*\{[^}]*text-align:\s*center/', $html);
        // จัดแถวตามความกว้างการ์ด — ต้องมีคลาสที่หัวการ์ดกราฟซ่อม
        $this->assertMatchesRegularExpression('/class="card-header mf-repair-head [^"]*">\s*<h3 class="card-title">สถิติการซ่อม/', $html);
        $this->assertStringContainsString('.mf-repair-head { container-type: inline-size; }', $html);
    }

    public function test_common_issues_count_checked_jobs_only_and_skip_zero_rows(): void
    {
        // ช่างตรวจแล้ว (สถานะ 1/2/3) ปีนี้: issue 2 ×2, issue 3 ×1, issue 1 ×1
        $this->repair('2026-03-01 09:00:00', 1, 2);
        $this->repair('2026-04-01 09:00:00', 3, 2);
        $this->repair('2026-05-01 09:00:00', 2, 3);
        $this->repair('2026-06-01 09:00:00', 1, 1);
        // ไม่นับ: กำลังดำเนินการ / ปีก่อน
        $this->repair('2026-07-01 09:00:00', 0, 4);
        $this->repair('2025-07-01 09:00:00', 1, 4);

        $res = $this->actingAs($this->admin)->get('/dashboard')->assertOk();
        $rows = $res->viewData('repairsByIssue');
        $this->assertSame(['Windows boot ไม่ขึ้น', 'Windows update ค้าง', 'รอตรวจสอบ'], $rows->pluck('issue_name')->all());
        $this->assertSame([2, 1, 1], $rows->pluck('successful_repairs')->all());
        $this->assertEquals([50.0, 25.0, 25.0], $rows->pluck('percentage')->all());
        $this->assertSame(4, $res->viewData('issueTotal'));
        $res->assertSee('ปัญหาที่พบบ่อย · ปี 2569')
            ->assertSee('จากงานที่ช่างตรวจแล้ว')
            ->assertSee('<th>สัดส่วน</th>', false)
            ->assertDontSee('ไม่ได้ใช้เลย');
    }

    public function test_common_issues_empty_year_is_safe(): void
    {
        $this->repair('2026-07-01 09:00:00', 0, 2);
        $this->actingAs($this->admin)->get('/dashboard')->assertOk()
            ->assertSee('ยังไม่มีงานซ่อมที่ช่างตรวจแล้วในปี 2569')
            ->assertDontSee('id="issueDonut"', false);
    }

    public function test_kpi_numbers_have_thousand_separators(): void
    {
        $rows = [];
        $now = now();
        for ($i = 0; $i < 1205; $i++) {
            $rows[] = ['inv_serial_number' => 'K' . $i, 'inv_rtaf_serial' => 'R' . $i, 'rec_organize' => $this->dep->id, 'inv_type' => $this->inv->inv_type, 'created_at' => $now, 'updated_at' => $now];
        }
        $base = Inventory::query()->find($this->inv->id)->getAttributes();
        $rows = array_map(fn ($r) => array_merge(array_diff_key($base, ['id' => 1, 'created_at' => 1, 'updated_at' => 1]), $r), $rows);
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('inventory')->insert($chunk);
        }
        $this->actingAs($this->admin)->get('/dashboard')->assertOk()
            ->assertSee('<h3 class="mf-kpi-value">1,206</h3>', false);
    }

    // ---------- 2.8.2: admin เห็นเฉพาะหน่วยตัวเอง / superadmin เห็นทั้งหมด ----------

    private function seedTwoUnits(): array
    {
        $other = $this->makeDepartment('XX', ['gong' => 'กองอื่น']);
        $otherInv = $this->makeInventory($other);
        $this->makeInventory($other);
        $this->makeUser(['user', 'XX']);
        $this->repair('2026-08-01 09:00:00', 1, 2);              // SV
        $this->repair('2026-09-01 09:00:00', 0, 1);              // SV ค้าง
        $this->repair('2026-08-02 09:00:00', 1, 3, $otherInv);   // XX
        $this->repair('2026-09-02 09:00:00', 0, 1, $otherInv);   // XX ค้าง
        $this->repair('2026-10-02 09:00:00', 0, 1, $otherInv);   // XX ค้าง
        return [$other, $otherInv];
    }

    public function test_admin_dashboard_counts_only_own_unit(): void
    {
        $this->seedTwoUnits();
        $res = $this->actingAs($this->admin)->get('/dashboard')->assertOk();

        $this->assertSame(2, $res->viewData('medfix_count'));
        $this->assertSame(1, $res->viewData('inventory_count'));
        $this->assertSame(1, $res->viewData('project_count'));
        $this->assertSame(1, $res->viewData('user_count'));
        $this->assertSame(['กองบริการ'], $res->viewData('gongs')->all());
        $this->assertSame(2, $res->viewData('repairSeries')['total']);
        $this->assertSame(['Windows boot ไม่ขึ้น'], $res->viewData('repairsByIssue')->pluck('issue_name')->all());
        $res->assertSee('แสดงข้อมูลเฉพาะหน่วย')->assertSee('<strong>SV</strong>', false)
            ->assertSee('ผู้ใช้งานในหน่วย')
            ->assertDontSee('>กองอื่น<', false)
            ->assertDontSee(route('users.permissions.index'), false)
            ->assertSee('<span class="right badge badge-warning">1</span>', false);   // งานค้างเฉพาะหน่วย

        $json = $this->actingAs($this->admin)
            ->getJson('/dashboard/repairs/filter?start_month=1&start_year=2026&end_month=12&end_year=2026')->json();
        $this->assertSame(2, $json['total']);
    }

    public function test_admin_cannot_read_other_unit_charts_by_changing_gong(): void
    {
        $this->seedTwoUnits();
        $g = $this->actingAs($this->admin)->getJson('/dashboard/inv-type-counts?gong=' . urlencode('กองอื่น'))->assertOk()->json();
        $this->assertSame(0, array_sum($g['data']));
        $t = $this->actingAs($this->admin)->getJson('/dashboard/inv-type-counts?group=1&gong=' . urlencode('กองอื่น'))->json();
        $this->assertSame(0, array_sum($t['data']));

        $org = $this->actingAs($this->admin)->getJson('/charts/inventory-by-org-type')->assertOk()->json();
        $this->assertSame(['กองบริการ'], $org['labels']);
    }

    public function test_superadmin_sees_every_unit(): void
    {
        $this->seedTwoUnits();
        $super = $this->makeUser(['user', 'admin', 'superadmin']);
        $res = $this->actingAs($super)->get('/dashboard')->assertOk();

        $this->assertSame(5, $res->viewData('medfix_count'));
        $this->assertSame(3, $res->viewData('inventory_count'));
        $this->assertSame(User::count(), $res->viewData('user_count'));
        $this->assertSame(['กองบริการ', 'กองอื่น'], $res->viewData('gongs')->all());
        $this->assertSame(5, $res->viewData('repairSeries')['total']);
        $this->assertSame(2, $res->viewData('repairsByIssue')->count());
        $res->assertSee('ทุกหน่วย')->assertSee(route('users.permissions.index'), false)
            ->assertSee('<span class="right badge badge-warning">3</span>', false);

        $g = $this->actingAs($super)->getJson('/dashboard/inv-type-counts?gong=' . urlencode('กองอื่น'))->json();
        $this->assertSame(2, array_sum($g['data']));
    }

    public function test_admin_without_unit_sees_empty_dashboard_safely(): void
    {
        $this->seedTwoUnits();
        $lonely = $this->makeUser(['user', 'admin']);
        $res = $this->actingAs($lonely)->get('/dashboard')->assertOk();
        $this->assertSame(0, $res->viewData('medfix_count'));
        $this->assertSame(0, $res->viewData('inventory_count'));
        $this->assertSame(0, $res->viewData('user_count'));
        $res->assertSee('บัญชีนี้ยังไม่ได้ผูกกับหน่วยใด');
    }
}
