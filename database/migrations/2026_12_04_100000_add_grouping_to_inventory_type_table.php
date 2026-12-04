<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * จัดกลุ่มประเภทสินทรัพย์ 3 กลุ่ม (requirement หัวหน้า 2026-12-04)
 *   1 = อุปกรณ์สาย สอ. 14 รายการ
 *   2 = คอมพิวเตอร์อื่นๆ (เครื่องคอมพิวเตอร์ในเกณฑ์ราคากลางฯ ต.ค. 2569 ที่ไม่อยู่ใน 14 รายการ — 10 รายการ)
 *   3 = อื่นๆ (ระบุเป็นข้อความเองใน inventory.inv_type_other)
 * ประเภทเดิมที่ไม่เข้ากลุ่ม (Desktop, Labtop, Printer ...) ไม่ลบ แต่ปิดไว้ (is_active = 0) รอจัดกลุ่ม
 * ข้อมูลอ้างอิงด้วยชื่อประเภท ไม่ใช้ id เพราะ id บนแต่ละเครื่องอาจไม่ตรงกัน
 */
return new class extends Migration
{
    /** ชื่อเดิม (สะกดผิด) => ชื่อที่ถูกต้อง */
    private const RENAMES = [
        'เครื่องคอมพิวเตอร์โน้ตบุ๊ค สำหรับงานสำนักงาน' => 'เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับงานสำนักงาน',
        'คอมพิวเตอร์เเท็ปเล็ต' => 'คอมพิวเตอร์แท็บเล็ต',
        'เครื่องพิมพ์พิเศษเลเซอร์/ชนิด LED ขาวดำ ชนิด Network แบบที่ 2' => 'เครื่องพิมพ์ชนิดเลเซอร์/ชนิด LED ขาวดำ ชนิด Network แบบที่ 2',
        'Ink Tank (เครื่องพิมพ์แบบฉีดหมึกพร้อมติดตั้งถังหมึกพิมพ์ (Ink Tank Printer))' => 'เครื่องพิมพ์แบบฉีดหมึกพร้อมติดตั้งถังหมึกพิมพ์ (Ink Tank Printer)',
        // "All in one" → "All In One" จับคู่ได้เองด้วยการเทียบแบบไม่สนตัวพิมพ์เล็ก/ใหญ่ (normalize)
    ];

    /** [ชื่อ, กลุ่ม, เป็นคอมพิวเตอร์ (มีสเปก CPU/RAM)] เรียงตามลำดับที่จะแสดง */
    private const CATALOG = [
        // กลุ่ม 1 — อุปกรณ์สาย สอ. 14 รายการ
        ['เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน', 1, true],
        ['เครื่องคอมพิวเตอร์ สำหรับงานประมวลผล แบบที่ 2', 1, true],
        ['เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับงานสำนักงาน', 1, true],
        ['คอมพิวเตอร์แท็บเล็ต', 1, true],
        ['เครื่องพิมพ์ชนิดเลเซอร์/ชนิด LED ขาวดำ ชนิด Network แบบที่ 2', 1, false],
        ['เครื่องพิมพ์ Multifunction ชนิดเลเซอร์ หรือชนิด LED ขาวดำ', 1, false],
        ['เครื่องพิมพ์แบบฉีดหมึกพร้อมติดตั้งถังหมึกพิมพ์ (Ink Tank Printer)', 1, false],
        ['สแกนเนอร์ สำหรับงานเก็บเอกสารระดับศูนย์บริการ แบบที่ 2', 1, false],
        ['เครื่องมัลติมีเดียโปรเจคเตอร์', 1, false],
        ['จอรับภาพ ชนิดมอเตอร์ไฟฟ้า', 1, false],
        ['โทรทัศน์ แอล อี ดี (LED TV)', 1, false],
        ['กล้องบันทึกภาพวิดีทัศน์ แบบ Digital', 1, false],
        ['ชุดเครื่องขยายเสียงสำหรับโต๊ะประชุม', 1, false],
        ['ชุดเครื่องขยายเสียงสำหรับห้องบรรยาย', 1, false],
        // กลุ่ม 2 — คอมพิวเตอร์อื่นๆ (10 รายการ)
        ['เครื่องคอมพิวเตอร์แม่ข่าย แบบที่ 1', 2, true],
        ['เครื่องคอมพิวเตอร์แม่ข่าย แบบที่ 2', 2, true],
        ['เครื่องคอมพิวเตอร์แม่ข่าย แบบที่ 3', 2, true],
        ['เครื่องคอมพิวเตอร์ สำหรับงานประมวลผล แบบที่ 1', 2, true],
        ['เครื่องคอมพิวเตอร์ All In One สำหรับงานสำนักงาน', 2, true],
        ['เครื่องคอมพิวเตอร์ All In One สำหรับงานประมวลผล', 2, true],
        ['เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับงานประมวลผล', 2, true],
        ['เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับรองรับงานในด้านปัญญาประดิษฐ์', 2, true],
        ['เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับการใช้งานผ่านเว็บเบราว์เซอร์และบริการออนไลน์เป็นหลัก แบบที่ 1', 2, true],
        ['เครื่องคอมพิวเตอร์โน้ตบุ๊ก สำหรับการใช้งานผ่านเว็บเบราว์เซอร์และบริการออนไลน์เป็นหลัก แบบที่ 2', 2, true],
        // กลุ่ม 3 — อื่นๆ
        ['อื่นๆ (ระบุ)', 3, false],
    ];

    /** ประเภทเดิมที่ไม่เข้ากลุ่ม — ปิดไว้ ไม่ลบ (ยังมีครุภัณฑ์อ้างอิงอยู่) */
    private const LEGACY = [
        'Desktop' => true, 'Labtop' => true,
        'Printer' => false, 'Monitor' => false, 'Projector' => false, 'Camera' => false, 'Scanner' => false,
    ];

    public function up(): void
    {
        Schema::table('inventory_type', function (Blueprint $table) {
            $table->unsignedTinyInteger('type_group')->nullable()->after('type_name');
            $table->boolean('is_active')->default(true)->after('type_group');
            $table->boolean('is_computer')->default(false)->after('is_active');
            $table->unsignedSmallInteger('sort_order')->default(0)->after('is_computer');
        });

        // เทียบชื่อแบบ normalize (ตัดช่องว่างซ้ำ/หัวท้าย, "เเ" → "แ", ไม่สนตัวพิมพ์เล็ก-ใหญ่) กันชื่อบน production ต่างกันนิดหน่อยแล้วเกิดแถวซ้ำ
        $byName = [];
        foreach (DB::table('inventory_type')->orderBy('id')->get(['id', 'type_name']) as $row) {
            $byName[$this->norm($row->type_name)] ??= $row->id;
        }

        foreach (self::RENAMES as $old => $new) {
            if (!isset($byName[$this->norm($new)]) && isset($byName[$this->norm($old)])) {
                $byName[$this->norm($new)] = $byName[$this->norm($old)];
            }
        }

        $catalogIds = [];
        foreach (self::CATALOG as $i => [$name, $group, $isComputer]) {
            $attrs = [
                'type_name'   => $name, // ชื่อที่สะกดถูกต้อง
                'type_group'  => $group,
                'is_active'   => true,
                'is_computer' => $isComputer,
                'sort_order'  => $i + 1,
                'updated_at'  => now(),
            ];
            $id = $byName[$this->norm($name)] ?? null;
            if ($id) {
                DB::table('inventory_type')->where('id', $id)->update($attrs);
            } else {
                $id = DB::table('inventory_type')->insertGetId(['created_at' => now()] + $attrs);
            }
            $catalogIds[] = $id;
        }

        foreach (self::LEGACY as $name => $isComputer) {
            if ($id = $byName[$this->norm($name)] ?? null) {
                DB::table('inventory_type')->where('id', $id)->update(['is_computer' => $isComputer]);
            }
        }

        // ประเภทอื่นที่ไม่อยู่ใน 3 กลุ่ม (ประเภทเดิม + ที่เคยเพิ่มเองบน production) — ไม่ลบ ปิดไว้รอจัดกลุ่ม
        DB::table('inventory_type')->whereNotIn('id', $catalogIds)->update([
            'type_group' => null,
            'is_active'  => false,
            'sort_order' => 900,
        ]);
    }

    private function norm(?string $name): string
    {
        $name = str_replace('เเ', 'แ', (string) $name);

        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)));
    }

    public function down(): void
    {
        // ไม่ลบประเภทที่เพิ่ม (อาจมีครุภัณฑ์ใช้อยู่แล้ว) — ถอดเฉพาะคอลัมน์จัดกลุ่ม
        Schema::table('inventory_type', function (Blueprint $table) {
            $table->dropColumn(['type_group', 'is_active', 'is_computer', 'sort_order']);
        });
    }
};
