<?php

namespace Tests\Concerns;

use App\Models\Department;
use App\Models\Inventory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * ฐานข้อมูลทดสอบของ MEDFIX+ บน sqlite :memory:
 * - เพิ่มฟังก์ชันแบบ MySQL ที่โค้ดใช้ (YEAR, MONTH, IF, CONCAT)
 * - สร้าง view_inventory_department / view_medfix_full (บน production สร้างใน DB เอง ไม่มี migration)
 * - ตัวช่วยสร้างผู้ใช้ หน่วย และครุภัณฑ์สมมติ
 */
trait MedfixDatabase
{
    use RefreshDatabase;

    protected function afterRefreshingDatabase()
    {
        $this->registerMysqlFunctions();

        DB::statement('DROP VIEW IF EXISTS view_inventory_department');
        DB::statement('CREATE VIEW view_inventory_department AS
            SELECT i.*, t.type_name, b.brand_name, p.project_name, pf.prefix_short AS prefix,
                   d.grom, d.gong, d.panag, d.fay, d.short_name AS dep_short_name
            FROM inventory i
            LEFT JOIN inventory_type t ON t.id = i.inv_type
            LEFT JOIN inventory_brand b ON b.id = i.inv_brand
            LEFT JOIN project p ON p.id = i.project_id
            LEFT JOIN prefix pf ON pf.id = i.rec_prefix
            LEFT JOIN department d ON d.id = i.rec_organize');

        DB::statement('DROP VIEW IF EXISTS view_medfix_full');
        DB::statement('CREATE VIEW view_medfix_full AS
            SELECT m.*, d.short_name AS dep_short_name
            FROM medfix m
            LEFT JOIN inventory i ON i.id = m.inv_id
            LEFT JOIN department d ON d.id = i.rec_organize');

        foreach (['superadmin', 'admin', 'user'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        DB::table('prefix')->insert(['id' => 1, 'prefix_short' => 'น.อ.', 'prefix_name' => 'นาวาอากาศเอก']);
        // ประเภทสินทรัพย์มาจาก migration จัดกลุ่ม (id 1 = เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน)
        DB::table('inventory_brand')->insert(['id' => 1, 'brand_name' => 'TestBrand']);
        DB::table('issue')->insert(['id' => 1, 'issue_name' => 'รอตรวจสอบ', 'issue_detail' => '-', 'inv_type' => 1]);
        DB::table('solving')->insert(['id' => 1, 'solving_title' => 'รอดำเนินการ']);
        DB::table('equipment')->insert(['id' => 1, 'equipment_name' => 'ไม่มี', 'equipment_detail' => '-']);
    }

    protected function setUpMedfixDatabase(): void
    {
        // ฟังก์ชันผูกกับ PDO — ลงทะเบียนซ้ำทุกเทสต์ให้ชัวร์
        $this->registerMysqlFunctions();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function registerMysqlFunctions(): void
    {
        $pdo = DB::connection()->getPdo();
        $pdo->sqliteCreateFunction('YEAR', fn ($d) => $d ? (int) substr((string) $d, 0, 4) : null, 1);
        $pdo->sqliteCreateFunction('MONTH', fn ($d) => $d ? (int) substr((string) $d, 5, 2) : null, 1);
        $pdo->sqliteCreateFunction('IF', fn ($c, $a, $b) => $c ? $a : $b, 3);
        $pdo->sqliteCreateFunction('CONCAT', fn (...$p) => in_array(null, $p, true) ? null : implode('', $p), -1);
    }

    protected function makeDepartment(string $shortName, array $attrs = []): Department
    {
        Role::findOrCreate($shortName, 'web');

        return Department::create(array_merge([
            'grom' => 'กรมแพทย์ทหารอากาศ',
            'gong' => 'กอง' . $shortName,
            'panag' => 'แผนก' . $shortName,
            'fay' => null,
            'short_name' => $shortName,
        ], $attrs));
    }

    /** ผู้ใช้สมมติ (ไม่มีรหัสผ่าน — ระบบจริงล็อกอินผ่าน API ทอ.) */
    protected function makeUser(array $roles = ['user'], string $username = null): User
    {
        $user = User::create([
            'username' => $username ?? 'test' . uniqid(),
            'rank' => 'น.ท.',
            'fname' => 'ทดสอบ',
            'lname' => 'ระบบ',
            'position' => 'เจ้าหน้าที่',
            'orgname' => 'กองทดสอบ',
        ]);
        $user->syncRoles($roles);

        return $user;
    }

    protected function makeProject(string $name = 'โครงการทดสอบ'): int
    {
        return DB::table('project')->insertGetId([
            'project_name' => $name,
            'project_company' => 'บริษัททดสอบ',
            'project_company_contact' => '000',
            'project_date' => '2026-01-01',
        ]);
    }

    protected function makeInventory(Department $dep, array $attrs = []): Inventory
    {
        $projectId = $attrs['project_id'] ?? $this->makeProject();

        return Inventory::create(array_merge([
            'project_id' => $projectId,
            'inv_type' => 1,
            'inv_brand' => 1,
            'inv_model' => 'Model-T',
            'inv_rtaf_serial' => 'RTAF-' . uniqid(),
            'inv_serial_number' => 'SN-' . uniqid(),
            'inv_name' => 'เครื่องทดสอบ',
            'rec_prefix' => 1,
            'rec_fname' => 'สมมติ',
            'rec_lname' => 'ทดสอบ',
            'rec_organize' => $dep->id,
        ], $attrs));
    }

    /** id ของประเภทสินทรัพย์ตามชื่อ (มาจาก migration จัดกลุ่ม) */
    protected function typeId(string $name): int
    {
        return (int) DB::table('inventory_type')->where('type_name', $name)->value('id');
    }

    /** ประเภทเดิมที่ปิดใช้แล้ว (เช่น Desktop) — บน production มีอยู่ก่อน migration */
    protected function legacyType(string $name, bool $isComputer = false): int
    {
        return DB::table('inventory_type')->insertGetId([
            'type_name' => $name, 'type_group' => null, 'is_active' => false,
            'is_computer' => $isComputer, 'sort_order' => 900,
        ]);
    }
}
