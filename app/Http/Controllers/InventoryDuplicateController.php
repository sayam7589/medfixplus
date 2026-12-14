<?php

namespace App\Http\Controllers;

use App\Support\InventoryDuplicates;
use App\Support\UnitScope;
use Illuminate\Http\Request;

/**
 * หน้าตรวจข้อมูลซ้ำ (2.14.0) — superadmin ดูกลุ่มสินทรัพย์ที่ Serial/MAC ตรงกัน แล้วแก้หรือลบทีละเครื่อง
 * 2.14.2: แยกตามผลการตรวจ (ซ้ำจริง / ต้องตรวจ / คนละเครื่อง) + เทียบสเปกแบบคอลัมน์ต่อเครื่อง
 */
class InventoryDuplicateController extends Controller
{
    public const KINDS = ['Serial', 'MAC'];

    public function index(Request $request)
    {
        $all = InventoryDuplicates::groups(UnitScope::departmentIds());
        $v = array_key_exists((string) $request->query('v'), InventoryDuplicates::VERDICTS) ? $request->query('v') : null;
        $groups = $v ? array_values(array_filter($all, fn ($g) => $g['verdict'] === $v)) : $all;

        $stats = ['groups' => count($all), 'machines' => array_sum(array_map(fn ($g) => count($g['members']), $all))];
        foreach (array_keys(InventoryDuplicates::VERDICTS) as $k) {
            $in = array_filter($all, fn ($g) => $g['verdict'] === $k);
            $stats[$k] = count($in);
            $stats[$k . '_machines'] = array_sum(array_map(fn ($g) => count($g['members']), $in));
        }

        return view('inventorys.duplicates', compact('groups', 'stats', 'v'));
    }
}
