<?php

namespace App\Http\Controllers;

use App\Models\Inventory_brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryBrandController extends Controller
{
    public function create()
    {
        $brands = Inventory_brand::all();

        $title = '! WARNING !';
        $text = "คุณต้องการลบชื่อยี่ห้อนี้ใช่หรือไม่";
        confirmDelete($title, $text);

        // 2.11.0: การ์ดสรุป — ยี่ห้อที่มีสินทรัพย์ใช้อยู่ / ยังไม่ถูกใช้ / ใช้มากที่สุด (หน้า superadmin เห็นทุกหน่วย)
        $perBrand = DB::table('inventory')->whereNotNull('inv_brand')->groupBy('inv_brand')->pluck(DB::raw('count(*)'), 'inv_brand');
        $topId = $perBrand->sortDesc()->keys()->first();
        $brandStats = [
            'total' => $brands->count(),
            'used' => $brands->filter(fn ($b) => ($perBrand[$b->id] ?? 0) > 0)->count(),
            'top_name' => $topId ? optional($brands->firstWhere('id', $topId))->brand_name : null,
            'top_count' => $topId ? (int) $perBrand[$topId] : 0,
        ];
        $brandStats['unused'] = $brandStats['total'] - $brandStats['used'];
        return view('inventory.brands', compact('brands', 'brandStats'));
    }

    public function store(Request $request)
    {
        //dd($request->brand);
        $request->validate([
            'brand' => 'required|string|max:255',
        ]);

        $inventory_brand = Inventory_brand::create([
            'brand_name' => $request->brand,
        ]);
        toast('บันทึกข้อมูล เสร็จสิ้น!', 'success');
        return redirect()->route('inventory_brands.create');
    }

    /**
     * Update the specified project in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Inventory  $project
     * @return \Illuminate\Http\Response
     */

    public function update(Request $request, $id)
    {
        $request->validate([
            'brand' => 'required|string|max:255',
        ]);

        $brand = Inventory_brand::findOrFail($id);
        $brand->update([
            'brand_name' => $request->brand,
        ]);
        toast('บันทึกข้อมูล เสร็จสิ้น!', 'success');
        return redirect()->route('inventory_brands.create');
    }
    public function destroy($id)
    {
        $brand = Inventory_brand::findOrFail($id);

        // ห้ามลบยี่ห้อที่ยังมีครุภัณฑ์ใช้อยู่ — foreign key ตั้ง onDelete cascade ไว้
        // ถ้าลบ ครุภัณฑ์ของทุกหน่วยที่ใช้ยี่ห้อนี้จะถูกลบตาม (Red team R20)
        $inUse = DB::table('inventory')->where('inv_brand', $brand->id)->count();
        if ($inUse > 0) {
            toast('ลบไม่ได้: ยังมีสินทรัพย์ใช้ยี่ห้อนี้อยู่ ' . $inUse . ' รายการ', 'error');
            return redirect()->route('inventory_brands.create');
        }

        $brand->delete();

        toast('ลบข้อมูล เสร็จสิ้น!', 'success');
        return redirect()->route('inventory_brands.create');
    }
}
