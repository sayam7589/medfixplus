<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\User;
use App\Support\QaAccounts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * บัญชี/หน่วยจำลองสำหรับทดสอบบน production (2.12.5)
 *
 * php artisan medfix:qa setup     → สร้างหน่วย QATESTA/QATESTB + บัญชี qa-test-* (รันซ้ำได้)
 * php artisan medfix:qa status    → บัญชีที่มี + ข้อมูล QA-TEST ที่ยังค้างในระบบ
 * php artisan medfix:qa teardown  → ลบบัญชี/หน่วย/role ของ QA (ไม่ยอมลบถ้ายังมีข้อมูลทดสอบค้าง)
 *
 * คำสั่งนี้ไม่ลบข้อมูลสินทรัพย์/งานซ่อมเอง — ทีมต้องลบผ่านหน้าเว็บ (เป็นการทดสอบปุ่มลบไปในตัว)
 */
class MedfixQa extends Command
{
    protected $signature = 'medfix:qa {action : setup | status | teardown}';

    protected $description = 'จัดการบัญชีจำลองสำหรับทดสอบ (QA) ทุก role';

    public function handle(): int
    {
        return match ($this->argument('action')) {
            'setup' => $this->setup(),
            'status' => $this->status(),
            'teardown' => $this->teardown(),
            default => $this->invalid(),
        };
    }

    private function setup(): int
    {
        Role::findOrCreate(QaAccounts::MARKER_ROLE, 'web');
        foreach (['user', 'admin'] as $base) {
            Role::findOrCreate($base, 'web');
        }

        foreach (QaAccounts::UNITS as $short => $gong) {
            Role::findOrCreate($short, 'web');
            Department::firstOrCreate(['short_name' => $short], [
                'grom' => 'QA-TEST',
                'gong' => $gong,
                'panag' => 'QA-TEST แผนกทดสอบ',
            ]);
        }

        foreach (QaAccounts::ACCOUNTS as $username => [$label, $roles]) {
            $user = User::firstOrCreate(['username' => $username], [
                'rank' => 'QA',
                'fname' => 'QA-TEST',
                'lname' => $label,
                'position' => 'บัญชีทดสอบระบบ',
                'orgname' => 'QA-TEST',
            ]);
            $user->syncRoles(array_merge($roles, [QaAccounts::MARKER_ROLE]));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->info('สร้างบัญชี QA เรียบร้อย — superadmin สวมสิทธิ์ได้จากเมนูผู้ใช้มุมขวาบน');

        return $this->status();
    }

    private function status(): int
    {
        $accounts = QaAccounts::accounts();
        $this->table(['บัญชี', 'ใช้ทดสอบ', 'roles'], $accounts->map(fn (User $u) => [
            $u->username,
            QaAccounts::label($u),
            $u->getRoleNames()->reject(fn ($r) => $r === QaAccounts::MARKER_ROLE)->implode(', ') ?: '-',
        ])->all());

        if (!QaAccounts::enabled()) {
            $this->warn('ปิดการสวมสิทธิ์อยู่ (MEDFIX_QA_IMPERSONATE=false)');
        }

        $left = $this->leftovers();
        $this->table(['ข้อมูลทดสอบที่ยังค้าง', 'จำนวน'], collect($left)->map(fn ($n, $k) => [$k, $n])->values()->all());
        $total = array_sum($left);
        if (($orphans = $this->qaOrphanUsers()->count()) > 0) {
            $this->line("  (ในนี้มีผู้ใช้เครื่องของสินทรัพย์ที่ลบแล้ว {$orphans} รายการ — teardown จะลบให้เอง)");
        }
        $total === 0 ? $this->info('ไม่มีข้อมูลทดสอบค้าง') : $this->warn("ยังมีข้อมูลทดสอบค้าง {$total} รายการ");

        return self::SUCCESS;
    }

    private function teardown(): int
    {
        // 2.12.6: ผู้ใช้เครื่องที่ค้างจากสินทรัพย์ทดสอบที่ลบไปแล้ว (ก่อน 2.12.6 การลบสินทรัพย์ไม่ลบตาม) — ลบเฉพาะในหน่วย QA
        $orphans = $this->qaOrphanUsers()->delete();
        if ($orphans > 0) {
            $this->line("ลบผู้ใช้เครื่องที่ค้างจากสินทรัพย์ทดสอบที่ลบแล้ว {$orphans} รายการ");
        }

        $left = array_filter($this->leftovers());
        if ($left !== []) {
            $this->error('ยังลบไม่ได้: มีข้อมูลทดสอบค้างอยู่ — ลบผ่านหน้าเว็บให้หมดก่อน');
            foreach ($left as $what => $n) {
                $this->line("  - {$what}: {$n}");
            }

            return self::FAILURE;
        }

        $users = User::where('username', 'like', QaAccounts::PREFIX . '%')->get();
        foreach ($users as $user) {
            $user->tokens()->delete();
            $user->syncRoles([]);
            $user->delete();
        }
        Department::whereIn('short_name', array_keys(QaAccounts::UNITS))->delete();
        Role::whereIn('name', array_merge(array_keys(QaAccounts::UNITS), [QaAccounts::MARKER_ROLE]))
            ->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->info("ลบบัญชี QA {$users->count()} บัญชี + หน่วยทดสอบ + role เรียบร้อย");

        return self::SUCCESS;
    }

    /** @return array<string,int> */
    private function leftovers(): array
    {
        $unitIds = Department::whereIn('short_name', array_keys(QaAccounts::UNITS))->pluck('id')->all();
        $like = 'QA-TEST%';

        $invIds = DB::table('inventory')
            ->where(fn ($q) => $q->whereIn('rec_organize', $unitIds)->orWhere('inv_name', 'like', $like))
            ->pluck('id')->all();

        return [
            'สินทรัพย์ (หน่วย QA หรือชื่อ QA-TEST)' => count($invIds),
            'งานแจ้งซ่อมของสินทรัพย์ทดสอบ' => DB::table('medfix')->whereIn('inv_id', $invIds)->count(),
            'ผู้ใช้เครื่องในหน่วย QA' => DB::table('personal_has_inv')->whereIn('org', $unitIds)->count(),
            'ผังเครือข่ายของหน่วย QA' => DB::table('network_diagrams')->whereIn('department_id', $unitIds)->count(),
            'โครงการ QA-TEST' => DB::table('project')->where('project_name', 'like', $like)->count(),
            'ยี่ห้อ QA-TEST' => DB::table('inventory_brand')->where('brand_name', 'like', $like)->count(),
            'ปัญหา QA-TEST' => DB::table('issue')->where('issue_name', 'like', $like)->count(),
            'วิธีแก้ QA-TEST' => DB::table('solving')->where('solving_title', 'like', $like)->count(),
            'หน่วยอื่นที่ชื่อ QA-TEST' => Department::where('gong', 'like', $like)
                ->whereNotIn('short_name', array_keys(QaAccounts::UNITS))->count()
                + Department::whereNull('short_name')->where('gong', 'like', $like)->count(),
        ];
    }

    private function qaOrphanUsers()
    {
        $unitIds = Department::whereIn('short_name', array_keys(QaAccounts::UNITS))->pluck('id')->map(fn ($id) => (string) $id)->all();

        return DB::table('personal_has_inv')->whereIn('org', $unitIds)
            ->whereNotIn('inv_id', DB::table('inventory')->select('id'));
    }

    private function invalid(): int
    {
        $this->error('ใช้ได้: setup | status | teardown');

        return self::FAILURE;
    }
}
