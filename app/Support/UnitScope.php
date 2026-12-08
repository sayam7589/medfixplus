<?php

namespace App\Support;

use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * ขอบเขตข้อมูลตามหน่วย (2.8.2)
 * - superadmin: เห็นทุกหน่วย → departmentIds() = null
 * - คนอื่น: เฉพาะหน่วยที่ short_name ตรงกับ role ของตัวเอง (convention เดียวกับหน้าข้อมูลสินทรัพย์/แจ้งซ่อม)
 */
class UnitScope
{
    /** @return int[]|null  null = ทุกหน่วย */
    public static function departmentIds(?User $user = null): ?array
    {
        $user ??= Auth::user();
        if (!$user) {
            return [];
        }
        if ($user->hasRole('superadmin')) {
            return null;
        }

        return Department::whereIn('short_name', $user->getRoleNames())
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /** จำกัด query ที่มีคอลัมน์หน่วย (เช่น inventory.rec_organize, department.id) */
    public static function apply($query, string $column, ?array $ids)
    {
        return $ids === null ? $query : $query->whereIn($column, $ids);
    }

    /** จำกัดงานแจ้งซ่อมตามหน่วยของครุภัณฑ์ (ตรงกับหน้ารายการแจ้งซ่อม) */
    public static function applyToRepairs($query, ?array $ids, string $invIdColumn = 'medfix.inv_id')
    {
        if ($ids === null) {
            return $query;
        }

        return $query->whereIn($invIdColumn, DB::table('inventory')->select('id')->whereIn('rec_organize', $ids));
    }
}
