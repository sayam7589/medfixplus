<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ช่องเพิ่มเติมตามไฟล์สำรวจคอมพิวเตอร์ (11-25-69) + ประเภท "อื่นๆ"
 * - inv_type_other : ข้อความที่ระบุเองเมื่อเลือกประเภท "อื่นๆ (ระบุ)"
 * - inv_network    : เครือข่ายที่ใช้ (ภายใน ทอ. / ภายนอก ทอ.)
 * - inv_usage_type : ประเภทการใช้งาน (ธุรการ(ทั่วไป), ห้องตรวจ, หอผู้ป่วย ...)
 * - rec_personal_tel / rec_org_tel : จากตัวเลขเป็นข้อความ (เบอร์มีขีด/หลายเบอร์/ขึ้นต้นด้วย 0)
 */
return new class extends Migration
{
    public function up(): void
    {
        // รันซ้ำได้: production รอบแรก (2026-12-08) เพิ่มคอลัมน์สำเร็จแต่ไปล้มตอนเปลี่ยนชนิดเบอร์โทร
        $add = fn (string $col) => !Schema::hasColumn('inventory', $col);
        Schema::table('inventory', function (Blueprint $table) use ($add) {
            if ($add('inv_type_other')) {
                $table->string('inv_type_other')->nullable()->after('inv_type');
            }
            if ($add('inv_network')) {
                $table->string('inv_network', 50)->nullable()->after('inv_mac_address');
            }
            if ($add('inv_usage_type')) {
                $table->string('inv_usage_type', 100)->nullable()->after('inv_status');
            }
        });

        $this->phonesTo('string');
    }

    public function down(): void
    {
        $this->phonesTo('integer');

        Schema::table('inventory', function (Blueprint $table) {
            $table->dropColumn(['inv_type_other', 'inv_network', 'inv_usage_type']);
        });
    }

    private function phonesTo(string $type): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            // MODIFY เก็บข้อมูลเดิมไว้ (ตัวเลขเดิมกลายเป็นข้อความ)
            $sqlType = $type === 'string' ? 'VARCHAR(100)' : 'INT';
            // ข้อมูลเก่าบน production มี created_at/updated_at = '0000-00-00 00:00:00'
            // MODIFY ต้องคัดลอกทั้งตาราง โหมด strict ของ Laravel (NO_ZERO_DATE) จึงปฏิเสธ → ผ่อนโหมดเฉพาะคำสั่งนี้แล้วคืนค่าเดิม
            $mode = DB::selectOne('SELECT @@SESSION.sql_mode AS m')->m;
            try {
                DB::statement("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
                DB::statement("ALTER TABLE inventory MODIFY rec_personal_tel {$sqlType} NULL, MODIFY rec_org_tel {$sqlType} NULL");
            } finally {
                DB::statement('SET SESSION sql_mode = ?', [$mode]);
            }
            return;
        }

        // sqlite (ใช้ตอนรันเทสต์): สร้างคอลัมน์ใหม่ คัดลอกค่า แล้วสลับชื่อ
        foreach (['rec_personal_tel', 'rec_org_tel'] as $col) {
            Schema::table('inventory', function (Blueprint $table) use ($col, $type) {
                $type === 'string'
                    ? $table->string($col . '_tmp', 100)->nullable()
                    : $table->integer($col . '_tmp')->nullable();
            });
            DB::statement("UPDATE inventory SET {$col}_tmp = {$col}");
            Schema::table('inventory', fn (Blueprint $table) => $table->dropColumn($col));
            Schema::table('inventory', fn (Blueprint $table) => $table->renameColumn($col . '_tmp', $col));
        }
    }
};
