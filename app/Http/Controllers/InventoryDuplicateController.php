<?php

namespace App\Http\Controllers;

use App\Support\InventoryDuplicates;
use App\Support\UnitScope;
use Illuminate\Http\Request;

/** หน้าตรวจข้อมูลซ้ำ (2.14.0) — superadmin ดูกลุ่มสินทรัพย์ที่ Serial/MAC/เลขครุภัณฑ์ตรงกัน แล้วแก้หรือลบทีละเครื่อง */
class InventoryDuplicateController extends Controller
{
    public const KINDS = ['Serial', 'MAC', 'เลขครุภัณฑ์'];

    public function index(Request $request)
    {
        $all = InventoryDuplicates::groups(UnitScope::departmentIds());
        $by = in_array($request->query('by'), self::KINDS, true) ? $request->query('by') : null;
        $groups = $by ? array_values(array_filter($all, fn ($g) => in_array($by, array_column($g['shared'], 0), true))) : $all;

        $stats = ['groups' => count($all), 'machines' => array_sum(array_map(fn ($g) => count($g['members']), $all))];
        foreach (self::KINDS as $k) {
            $stats[$k] = count(array_filter($all, fn ($g) => in_array($k, array_column($g['shared'], 0), true)));
        }

        return view('inventorys.duplicates', compact('groups', 'stats', 'by'));
    }
}
