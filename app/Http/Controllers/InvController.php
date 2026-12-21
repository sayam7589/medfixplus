<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\Project;
use App\Models\Inventory_brand;
use App\Models\Inventory_type;
use App\Models\Prefix;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Models\PersonalHasInv;
use App\Models\Medfix;
use Illuminate\Support\Facades\DB;
Use Alert;
use App\Models\Issue;
use App\Models\Solving;
use Carbon\Carbon;
use App\Models\InventoryDepartmentView;
use App\Models\Department;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Support\InventoryTypeCatalog;

class InvController extends Controller
{
    /** 2.15.15: ช่องที่เป็นของเครื่องนั้นเครื่องเดียว — ไม่จำไปเติมให้เครื่องถัดไป */
    private const PER_DEVICE_FIELDS = ['inv_name', 'inv_rtaf_serial', 'inv_serial_number', 'inv_mac_address', 'inv_picture'];

    /**
     * 2.15.15: บันทึกสำเร็จ แต่ถ้าเลขครุภัณฑ์/Serial ไปซ้ำกับเครื่องอื่น เตือนให้ตรวจ (ไม่บล็อก — ข้อมูลจริงมีกรณีเครื่องเดียวกันลงสองหน่วย)
     * นับทั้งระบบแต่บอกแค่จำนวน ไม่บอกว่าเป็นของหน่วยไหน
     */
    private function savedToast(string $ok, array $data, int $id): void
    {
        $hits = [];
        foreach (['inv_rtaf_serial' => 'เลขครุภัณฑ์', 'inv_serial_number' => 'Serial'] as $col => $label) {
            $v = trim((string) ($data[$col] ?? ''));
            if (mb_strlen($v) < 3 || in_array(mb_strtolower($v), ['-', '--', 'n/a', 'na', 'none', 'ไม่มี', 'ไม่ระบุ'], true)) {
                continue;
            }
            $n = Inventory::where($col, $v)->where('id', '!=', $id)->count();
            if ($n > 0) {
                $hits[] = $label . ' "' . $v . '" ซ้ำกับรายการเดิม ' . $n . ' รายการ';
            }
        }
        if ($hits === []) {
            toast($ok, 'success');

            return;
        }
        alert()->warning($ok . ' แต่พบเลขซ้ำ', implode(' · ', $hits) . ' — ถ้าเป็นเครื่องเดียวกันให้รวมรายการที่เมนู "ตรวจข้อมูลซ้ำ"');
    }

    public function index()
    {

        $user = Auth::user();
        $roles = $user->getRoleNames();
        //$inventory = InventoryDepartmentView::all();
        $inventory = InventoryDepartmentView::whereIn('dep_short_name', $roles)->get();
        // คอลัมน์ใหม่ (อื่นๆ/เครือข่าย/การใช้งาน/กลุ่ม) ยังไม่อยู่ใน view บน production → ดึงจากตาราง inventory
        $extras = Inventory::with('type')
            ->whereIn('id', $inventory->pluck('id'))
            ->get(['id', 'inv_type', 'inv_type_other', 'inv_network', 'inv_usage_type'])
            ->keyBy('id');
        $title = '! WARNING !';
        $text = "คุณต้องการลบข้อมูลสินทรัพย์นี้นี้ใช่หรือไม่";
        confirmDelete($title, $text);
        //dd($inventory);
        //dd($roles);
        // ตัวเลือกของตัวกรอง สร้างจากข้อมูลที่ผู้ใช้เห็นจริงเท่านั้น (ไม่รั่วชื่อหน่วยอื่น)
        // ประเภทที่เลือกได้: ทุกประเภทใน 3 กลุ่ม (ครบตามรายการ แม้ยังไม่มีเครื่อง) + ประเภทเดิมที่ยังมีเครื่องของผู้ใช้คนนี้
        // ชื่อประเภทใช้ชื่อเต็มตรงกับหน้าเพิ่ม/แก้ไข (2.8.3 — เดิมใช้ชื่อย่อ ผู้ใช้สับสน)
        $filterTypes = Inventory_type::where('is_active', true)->get()
            ->concat($extras->pluck('type')->filter()->where('is_active', false))
            ->unique('id')
            ->map(fn ($t) => ['id' => $t->id, 'group' => (int) $t->type_group, 'label' => $t->type_name, 'full' => $t->type_name, 'sort' => [(int) ($t->type_group ?: 9), (int) $t->sort_order, $t->id]])
            ->sortBy('sort')->values();
        $filterUnits = $inventory->filter(fn ($r) => $r->gong)->groupBy('gong')
            ->map(fn ($rows) => $rows->pluck('panag')->filter()->unique()->sort()->values())->sortKeys();
        $filterUsages = $extras->pluck('inv_usage_type')->filter()->unique()->sort()->values();

        // 2.12.1: เหลือแค่จำนวนทั้งหมดสำหรับคำอธิบายหัวหน้า (เอาการ์ดสรุปออกจากหน้านี้แล้ว)
        $stats = ['total' => $inventory->count()];

        return view('inventorys.index', compact('inventory', 'extras', 'filterTypes', 'filterUnits', 'filterUsages', 'stats'));
        // $inventory = Inventory::all();



        // //dd($inventory);
        // return view('inventorys.index', compact('inventory'));
    }

    public function view(Inventory $inventory)
    {
        $extra = $inventory;

        return view('inventorys.view', compact('inventory', 'extra'));
    }

    /**
     * หน้าดูรายละเอียดครุภัณฑ์ (GET /inventorys/{id})
     * เดิมไม่มี method นี้ → error 500 · ดูได้เฉพาะครุภัณฑ์ของหน่วยที่ตัวเองมีสิทธิ์
     * /inventorys_show (ไม่มี id) พากลับหน้ารายการ
     */
    public function show($id = null)
    {
        if ($id === null) {
            toast('กรุณาเลือกสินทรัพย์จากรายการ', 'info');
            return redirect()->route('inventorys.index');
        }

        $roles = Auth::user()->getRoleNames();
        $inventory = InventoryDepartmentView::whereIn('dep_short_name', $roles)->where('id', $id)->first();

        if (!$inventory) {
            logAccessDenied('department', ['action' => 'inventory.show', 'inventory_id' => $id]);
            toast('คุณไม่มีสิทธิ์ดูข้อมูลนี้', 'error');
            return redirect()->route('inventorys.index');
        }

        // view_inventory_department บน production สร้างก่อนมีคอลัมน์ใหม่ จึงอ่านคอลัมน์ใหม่จากตาราง inventory ตรง ๆ
        // 2.15.15: เพิ่มชื่อเครื่อง ผู้ถือครอง และหน่วย (อุซางิเจอว่าหน้าดูไม่แสดง) — อ่านจากตาราง inventory ตรงเหมือนกัน
        $extra = Inventory::with(['type', 'prefix', 'department'])->find($id, [
            'id', 'inv_name', 'inv_type', 'inv_type_other', 'inv_network', 'inv_usage_type',
            'rec_prefix', 'rec_fname', 'rec_lname', 'rec_personal_tel', 'rec_org_tel', 'rec_organize',
        ]);

        return view('inventorys.view', compact('inventory', 'extra'));
    }

    public function create(Request $request)
    {
        $inventory = Project::all();
        $types = $this->typeOptions();
        $brands = Inventory_brand::all();
        $prefixs = Prefix::all();
        // ค่าจากเครื่องที่บันทึกล่าสุด (ช่วยกรอกเครื่องรุ่นเดียวกันต่อ) — แต่ถ้าเพิ่งบันทึกไม่ผ่าน ใช้ค่าที่ผู้ใช้พิมพ์ไว้ก่อน (2.12.6)
        // 2.15.15: ไม่จำเลขเฉพาะเครื่อง (ชื่อ/เลขครุภัณฑ์/Serial/MAC) — เดิมเติมเลขเดิมให้ แก้แค่ชื่อแล้วกดบันทึกก็ได้เครื่องเลขซ้ำ
        $remembered = Arr::except($request->session()->get('formData', []), self::PER_DEVICE_FIELDS);
        $formData = array_merge($remembered, (array) $request->old());

        // ดึงเฉพาะหน่วยที่ user มีสิทธิ์ (อิงตาม role ที่ตรงกับ short_name)
        $roles = Auth::user()->getRoleNames();
        $myDepartments = Department::whereIn('short_name', $roles)
            ->orderBy('short_name')
            ->orderBy('gong')
            ->orderBy('panag')
            ->orderBy('fay')
            ->get();

        return view('inventorys.create', compact('inventory', 'types', 'brands', 'formData','prefixs','myDepartments'));

    }

    public function store(Request $request)
    {
        $this->normalizeSetupYear($request);

        $validate = $request->validate([
            'project_id' => 'required|integer',
            'inv_type' => $this->typeRule(),
            'inv_type_other' => 'nullable|string|max:255',
            'inv_network' => ['nullable', Rule::in(InventoryTypeCatalog::NETWORKS)],
            'inv_usage_type' => 'nullable|string|max:100',
            'inv_brand' => 'required|integer',
            'inv_model' => 'required|string|max:255',
            'inv_detail' => 'nullable|string|max:255',
            'inv_rtaf_serial' => 'required|string|max:255',
            'inv_serial_number' => 'required|string|max:255',
            'inv_mac_address' => 'nullable|string|max:255',
            'inv_cpu' => 'nullable|string|max:255',
            'inv_ram' => 'nullable|string|max:255',
            'inv_ram_speed' => 'nullable|integer',
            'inv_storage_type' => 'nullable|string|max:255',
            'inv_storage_size' => 'nullable|integer',
            'inv_os_type' => 'nullable|string|max:255',
            'inv_os_version' => 'nullable|string|max:255',
            'inv_os_copyright' => 'nullable|integer',
            'inv_name' => 'required|string|max:255',
            'inv_msoffice_version' => 'nullable|string|max:255',
            'inv_msoffice_copyright' => 'nullable|integer',
            'inv_antivirus' => 'nullable|string|max:255',
            'inv_antivirus_copyright' => 'nullable|integer',
            'inv_setup_year' => 'nullable|date_format:Y-m-d',
            'inv_status' => 'nullable|integer',
            'inv_cpu_clock' => 'nullable|string|max:255',
            'inv_picture' => 'nullable|file|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'rec_prefix' => 'nullable|string|max:255',
            'rec_fname' => 'nullable|string|max:255',
            'rec_lname' => 'nullable|string|max:255',
            'rec_personal_tel' => 'nullable|string|max:100',
            'rec_org_tel' => 'nullable|string|max:100',
            'rec_organize' => 'nullable|string|max:255',
            'rec_address' => 'nullable|string|max:255',
        ]);

        $request->session()->put('formData', $validate);
        $validate = $this->withTypeOther($validate);


        $shortDepName = Department::where('id', $validate['rec_organize'] ?? null)->value('short_name');
        $user = Auth::user();
        //dd($user->hasRole($shortDepName));
        if (!$shortDepName) {
            // 2.15.15: ไม่ได้เลือกหน่วย — เดิมขึ้น "ไม่มีสิทธิ์เพิ่มข้อมูลให้กับ " ต่อท้ายว่าง
            toast('กรุณาเลือกหน่วยผู้ใช้', 'error');
            return redirect()->route('inventorys.create')->withInput();
        }
        if (!$user->hasRole($shortDepName)) {
            logAccessDenied('department', ['action' => 'inventory.store', 'target_department' => $shortDepName]);
            toast('คุณไม่มีสิทธิ์ในการเพิ่มข้อมูลให้กับ '.$shortDepName, 'error');
            return redirect()->route('inventorys.create');
        }
        try {
            $check = Inventory::create($validate);

            if ($check) {
                $this->savedToast('เพิ่มข้อมูลเรียบร้อยแล้ว', $validate, $check->id);
                return redirect()->route('inventorys.create');
            }

            // fallback กรณี create ไม่สำเร็จ (เดิมไม่มี return → หน้าขาว)
            toast('เกิดข้อผิดพลาด กรุณาลองใหม่', 'error');
            return redirect()->route('inventorys.create');

        } catch (\Exception $e) {
            \Log::error('Inventory store error: ' . $e->getMessage());
            toast('เกิดข้อผิดพลาด กรุณาลองใหม่','error');
            return redirect()->route('inventorys.create');
        }
    }
    /**
     * Show the form for editing the specified project.
     *
     * @param  \App\Models\Inventory  $inventory
     * @return \Illuminate\Http\Response
     */

    public function edit($id = null)
    {
        // /inventorys_edit (ไม่มี id) เดิม error 500 → พากลับหน้ารายการ
        if ($id === null) {
            toast('กรุณาเลือกสินทรัพย์ที่ต้องการแก้ไขจากรายการ', 'info');
            return redirect()->route('inventorys.index');
        }

        $user = Auth::user();
        $roles = $user->getRoleNames();
        $invcheck = InventoryDepartmentView::whereIn('dep_short_name', $roles)->Where('id', $id)->first();
        if (!$invcheck) {
            logAccessDenied('department', ['action' => 'inventory.edit', 'inventory_id' => $id]);
            toast('คุณไม่มีสิทธิ์แก้ไขข้อมูลนี้', 'error');
            return redirect()->route('inventorys.index');
        }
        $inventory = Inventory::findOrFail($id);
        // 2.12.6: บันทึกไม่ผ่าน → แสดงค่าที่ผู้ใช้แก้ไว้ ไม่ใช่ค่าเดิมในฐานข้อมูล (ไม่บันทึกลงฐานข้อมูล แค่แสดงในฟอร์ม)
        foreach ((array) request()->old() as $field => $value) {
            if ($field !== 'inv_setup_year' && in_array($field, $inventory->getFillable(), true) && !is_array($value)) {
                $inventory->setAttribute($field, $value);
            }
        }
        $project = Project::all();
        $types = $this->typeOptions((int) $inventory->inv_type);
        $brands = Inventory_brand::all();
        $prefixs = Prefix::all();

        // ดึงเฉพาะหน่วยที่ user มีสิทธิ์ (อิงตาม role ที่ตรงกับ short_name)
        $myDepartments = Department::whereIn('short_name', $roles)
            ->orderBy('short_name')
            ->orderBy('gong')
            ->orderBy('panag')
            ->orderBy('fay')
            ->get();

        return view('inventorys.edit', compact('inventory','project','types', 'brands','prefixs','myDepartments'));


    }



    /**
     * Show the form for editing the specified project.
     *
     * @param  \App\Models\Inventory  $inventory
     * @return \Illuminate\Http\Response
     */

    public function showqr($id)
    {
        // 2.12.6: ตรวจหน่วยแบบเดียวกับหน้าดู/แก้ไข (เดิมเปิดหน้าพิมพ์ QR ของหน่วยอื่นได้)
        if (!InventoryDepartmentView::whereIn('dep_short_name', Auth::user()->getRoleNames())->where('id', $id)->exists()) {
            logAccessDenied('department', ['action' => 'inventory.showqr', 'inventory_id' => $id]);
            toast('คุณไม่มีสิทธิ์ดูข้อมูลนี้', 'error');
            return redirect()->route('inventorys.index');
        }
        $inventory = Inventory::findOrFail($id);
        $qrcode = QrCode::size(400)
                        ->generate('https://medfix.site/inventory/'.$id);  //edit qrcode here

        return view('inventorys.qr', compact('inventory', 'qrcode'));
    }
    public function showqr2($id)
    {
        // 2.12.6: ตรวจหน่วยแบบเดียวกับหน้าดู/แก้ไข (เดิมเปิดหน้าพิมพ์ QR ของหน่วยอื่นได้)
        if (!InventoryDepartmentView::whereIn('dep_short_name', Auth::user()->getRoleNames())->where('id', $id)->exists()) {
            logAccessDenied('department', ['action' => 'inventory.showqr2', 'inventory_id' => $id]);
            toast('คุณไม่มีสิทธิ์ดูข้อมูลนี้', 'error');
            return redirect()->route('inventorys.index');
        }
        $inventory = Inventory::findOrFail($id);
        $qrcode = QrCode::size(400)
                        ->generate('https://medfix.site/inventory/'.$id);  //edit qrcode here

        return view('inventorys.qr2', compact('inventory', 'qrcode'));
    }


    /**
     * Show the form for editing the specified project.
     *
     * @param  \App\Models\Inventory  $inventory
     * @return \Illuminate\Http\Response
     */

     public function showmulqr(Request $request)
    {
        // Check if the request is a POST request (from AJAX)
        if ($request->isMethod('post')) {
            $find = $request->input('ids');

            if (!is_array($find)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid data received',
                ]);
            }

            $ids = implode(',', $find);

            // Return a JSON response with the redirect URL
            return response()->json([
                'status' => 'success',
                'redirect_url' => route('inventorys.mulqr') . '?ids=' . $ids,
            ]);
        }

        // Handle the GET request (for displaying the QR codes)
        if ($request->isMethod('get')) {
            // 2.9.0: รับเฉพาะตัวเลข · จำกัดตามหน่วย (superadmin ทุกหน่วย) · ไม่พบ → กลับหน้ารายการ
            // (เดิมเรียก view errors.general ที่ไม่มีอยู่จริง → 500 และพิมพ์ QR เครื่องหน่วยอื่นได้)
            $ids = collect(explode(',', (string) $request->query('ids')))
                ->map(fn ($v) => trim($v))->filter(fn ($v) => ctype_digit($v))->map(fn ($v) => (int) $v)->unique()->values();

            $inventories = $ids->isEmpty() ? collect() : \App\Support\UnitScope::apply(
                Inventory::whereIn('id', $ids), 'rec_organize', \App\Support\UnitScope::departmentIds()
            )->get();

            if ($inventories->isEmpty()) {
                toast('ไม่พบสินทรัพย์ที่เลือก หรือไม่มีสิทธิ์พิมพ์ QR ของรายการนี้', 'error');
                return redirect()->route('inventorys.index');
            }

            $qrcodes = $inventories->mapWithKeys(function ($inventory) {
                // No need for manual URL modification
                return [$inventory->id => QrCode::size(350)->generate('https://medfix.site/inventory/'.$inventory->id)];
            });

            return view('inventorys.mulqr', compact('inventories', 'qrcodes'));
        }

        // Fallback in case the method is neither POST nor GET
        return response()->json([
            'status' => 'error',
            'message' => 'Invalid request method',
        ]);
    }


    public function update(Request $request, Inventory $inventory)
    {
        $user = Auth::user();
        $roles = $user->getRoleNames();
        $invcheck = InventoryDepartmentView::whereIn('dep_short_name', $roles)->Where('id', $inventory->id)->first();
        if (!$invcheck) {
            logAccessDenied('department', ['action' => 'inventory.update', 'inventory_id' => $inventory->id]);
            toast('คุณไม่มีสิทธิ์แก้ไขข้อมูลนี้', 'error');
            return redirect()->route('inventorys.index');
        }
        $this->normalizeSetupYear($request);
        $validated = $request->validate([
            'project_id' => 'required|integer',
            'inv_type' => $this->typeRule((int) $inventory->inv_type),
            'inv_type_other' => 'nullable|string|max:255',
            'inv_network' => ['nullable', Rule::in(InventoryTypeCatalog::NETWORKS)],
            'inv_usage_type' => 'nullable|string|max:100',
            'inv_brand' => 'nullable|integer',
            'inv_model' => 'nullable|string|max:255',
            'inv_detail' => 'nullable|string|max:255',
            'inv_rtaf_serial' => 'nullable|string|max:255',
            'inv_serial_number' => 'nullable|string|max:255',
            'inv_mac_address' => 'nullable|string|max:255',
            'inv_cpu' => 'nullable|string|max:255',
            'inv_ram' => 'nullable|string|max:255',
            'inv_ram_speed' => 'nullable|integer',
            'inv_storage_type' => 'nullable|string|max:255',
            'inv_storage_size' => 'nullable|integer',
            'inv_os_type' => 'nullable|string|max:255',
            'inv_os_version' => 'nullable|string|max:255',
            'inv_os_copyright' => 'nullable|integer',
            'inv_name' => 'required|string|max:255',
            'inv_msoffice_version' => 'nullable|string|max:255',
            'inv_msoffice_copyright' => 'nullable|integer',
            'inv_antivirus' => 'nullable|string|max:255',
            'inv_antivirus_copyright' => 'nullable|integer',
            'inv_setup_year' => 'nullable|date_format:Y-m-d',
            'inv_status' => 'nullable|integer',
            'inv_cpu_clock' => 'nullable|string|max:255',
            'inv_picture' => 'nullable|file|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'rec_prefix' => 'nullable|string|max:255',
            'rec_fname' => 'nullable|string|max:255',
            'rec_lname' => 'nullable|string|max:255',
            'rec_personal_tel' => 'nullable|string|max:100',
            'rec_org_tel' => 'nullable|string|max:100',
            'rec_organize' => 'nullable|string|max:255',
            'rec_address' => 'nullable|string|max:255',
        ]);
        $shortDepName = Department::where('id', $request->rec_organize)->value('short_name');
        $user = Auth::user();
        //dd($user->hasRole($shortDepName));
        if (!$shortDepName || !$user->hasRole($shortDepName)) {
            logAccessDenied('department', ['action' => 'inventory.update.move', 'inventory_id' => $inventory->id, 'target_department' => $shortDepName]);
            toast('คุณไม่มีสิทธิ์ในการแก้ไขข้อมูลให้กับ '.$shortDepName, 'error');
            return redirect()->route('inventorys.create');
        }
        // ใช้ข้อมูลที่ผ่าน validation เท่านั้น (เดิมใช้ $request->all() เสี่ยง mass assignment)
        $validated = $this->withTypeOther($validated);
        $check = $inventory->update($validated);

        if($check){
            $this->savedToast('บันทึกข้อมูลเรียบร้อยแล้ว', $validated, $inventory->id);
            return redirect()->route('inventorys.index');
        } else {
            toast('เกิดข้อผิดพลาด', 'error');
            return redirect()->back()->withInput();
        }
    }

     /**
     * Remove the specified project from storage.
     *
     * @param  \App\Models\Inventory  $project
     * @return \Illuminate\Http\Response
     */

    public function destroy(Inventory $inventory)
    {
        // ตรวจสิทธิ์ตามหน่วยงาน เช่นเดียวกับ edit/update (เดิมไม่มีการตรวจ → ลบข้ามหน่วยได้)
        $user = Auth::user();
        $roles = $user->getRoleNames();
        $invcheck = InventoryDepartmentView::whereIn('dep_short_name', $roles)->where('id', $inventory->id)->first();
        if (!$invcheck) {
            logAccessDenied('department', ['action' => 'inventory.destroy', 'inventory_id' => $inventory->id]);
            toast('คุณไม่มีสิทธิ์ลบข้อมูลนี้', 'error');
            return redirect()->route('inventorys.index');
        }

        try {
            // 2.12.6: ลบผู้ใช้เครื่องของสินทรัพย์นี้ด้วย (ตารางไม่มี foreign key จึงค้างเมื่อลบสินทรัพย์) — งานซ่อมลบตาม FK cascade อยู่แล้ว
            $check = DB::transaction(function () use ($inventory) {
                PersonalHasInv::where('inv_id', $inventory->id)->delete();

                return $inventory->delete();
            });

            if($check){
                toast('ลบข้อมูลเรียบร้อยแล้ว', 'success');
                // 2.14.0: ลบจากหน้าตรวจข้อมูลซ้ำ → กลับหน้าเดิม (ค่าคงที่ ไม่รับ URL จากผู้ใช้)
                if (request('back') === 'duplicates' && Auth::user()->hasRole('superadmin')) {
                    return redirect()->route('inventory_duplicates.index');
                }
                return redirect()->route('inventorys.index');
            } else {
                toast('เกิดข้อผิดพลาด', 'error');
                return redirect()->route('inventorys.index');
            }
        } catch (\Exception $e) {
            // ไม่แสดงข้อความ error ของฐานข้อมูลให้ผู้ใช้เห็น (อาจมีรายละเอียดภายใน) — เก็บลง log แทน
            \Log::error('Inventory destroy error: ' . $e->getMessage());
            toast('เกิดข้อผิดพลาด ลบข้อมูลไม่สำเร็จ', 'error');
            return redirect()->route('inventorys.index');
        }
    }


    public function profile($id)
    {
        // ผู้ใช้เครื่อง = คนที่ลงทะเบียนผ่าน QR ล่าสุด (2.9.0 — เดิมใช้ first() ได้คนแรกเสมอ คนใหม่ลงทะเบียนแล้วไม่เห็นผล)
        $personal_data = PersonalHasInv::where('inv_id', $id)->orderByDesc('created_at')->orderByDesc('id')->first();

        $personal = ([
            'prefix' => '',
            'fname' => '',
            'lname' => ''
        ]);
        //dd($personal_data->fname);
        if ($personal_data != null) {
            $personal = [
                'prefix' => $personal_data->prefix,
                'fname' => $personal_data->fname,
                'lname' => $personal_data->lname
            ];
        }
        $inv = Inventory::findOrFail($id);
        $prefix = Prefix::all();
        $medfix_status = Medfix::where('inv_id', '=', $id)->where('medfix_status', '=', 0)->count();
        $medfix_status2 = Medfix::where('inv_id', '=', $id)->where('medfix_status', '<', 4)->count();
        ///////////////////// เช็คคิวซ่อม
        $qu = Medfix::where('medfix_status', '=', 0)->count();
        ///////////////////// แสดงข้อมูลปิดงาน
        $repair = Medfix::where('inv_id', '=', $id)->where('medfix_status', '=', 0)->first();
        $medfixs = Medfix::select(DB::raw('YEAR(medfix_date) as year'),
            'medfix_owner_prefix',
            'medfix_owner_fname',
            'medfix_owner_lname',
            'medfix_user_id',
            'medfix_user_org',
            'medfix_detail',
            'medfix_tel',
            'medfix_pic',
            'medfix_ticket_date',
            'medfix_technician_user_id',
            'issue_id',
            'solving_id',
            'medfix_technician_comment',
            'medfix_upgrade_equipment',
            'medfix_upgrade_detail',
            'medfix_status',
            'medfix_date',
            'created_at',
            'updated_at')
            ->orderByRaw('YEAR(medfix_date) desc')
            ->orderBy('id', 'desc')
            ->where('inv_id', '=', $id)->get();
        $issues = Issue::all();
        $solvings = Solving::all();

        //dd($medfixs);

        $historys = DB::table('medfix')
            ->join('prefix', 'medfix.medfix_owner_prefix', '=', 'prefix.id')
            ->join('department', 'medfix.medfix_user_org', '=', 'department.id') // Join กับ department
            ->select(
                'prefix.prefix_short as prefix',
                'medfix_owner_fname as fname',
                'medfix_owner_lname as lname',
                // ใช้ CONCAT พร้อมกับตรวจสอบ null
                DB::raw('CONCAT(
                    IF(department.gong IS NOT NULL, CONCAT(department.gong), ""),
                    IF(department.panag IS NOT NULL, CONCAT("  ", department.panag), ""),
                    IF(department.fay IS NOT NULL, CONCAT("  ", department.fay), "")
                ) as organize'),
                'medfix_ticket_date as activity_date',
                DB::raw('"แจ้งซ่อม" as activity_type')
            )
            ->where('inv_id', $id)
            ->unionAll(
                DB::table('personal_has_inv')
                    ->join('prefix', 'personal_has_inv.prefix', '=', 'prefix.id')
                    ->join('department', 'personal_has_inv.org', '=', 'department.id') // Join กับ department
                    ->select(
                        'prefix.prefix_short as prefix',
                        'fname',
                        'lname',
                        // ใช้ CONCAT พร้อมกับตรวจสอบ null
                        DB::raw('CONCAT(
                            IF(department.gong IS NOT NULL, CONCAT(department.gong), ""),
                            IF(department.panag IS NOT NULL, CONCAT("  ", department.panag), ""),
                            IF(department.fay IS NOT NULL, CONCAT("  ", department.fay), "")
                        ) as organize'),
                        'personal_has_inv.created_at as activity_date',
                        DB::raw('"ลงทะเบียนผู้ใช้เครื่อง" as activity_type')
                    )
                    ->where('inv_id', $id)
            )
            ->orderBy('activity_date', 'desc')
            ->get();




        // 2.15.10: แท็บ "ภาพรวม" ในโปรไฟล์เครื่อง — เดิมนับเฉพาะปีปัจจุบันแต่ไม่บอกปี เครื่องที่ซ่อมปีก่อนเลยเห็นกราฟว่าง
        // ตอนนี้สรุปงานซ่อมที่ปิดแล้วทั้งหมดของเครื่องนี้ (ทุกปี) · งานที่ไม่ได้เลือกปัญหา → "ไม่ระบุ"
        $totalRepairs = DB::table('medfix')
            ->where('inv_id', '=', $id)
            ->where('medfix_status', '=', 1)
            ->count();

        $repairsByIssue = DB::table('medfix')
            ->leftJoin('issue', 'medfix.issue_id', '=', 'issue.id')
            ->selectRaw("COALESCE(issue.issue_name, 'ไม่ระบุ') AS issue_name")
            ->selectRaw('COUNT(*) AS successful_repairs')
            ->selectRaw('ROUND(COUNT(*) * 100.0 / ?, 1) AS percentage', [max($totalRepairs, 1)])
            ->where('medfix.inv_id', '=', $id)
            ->where('medfix.medfix_status', '=', 1)
            ->groupByRaw("COALESCE(issue.issue_name, 'ไม่ระบุ')")
            ->orderByDesc('successful_repairs')
            ->get();

        $now = Carbon::now();
        $sixMonthsAgo = $now->copy()->subMonths(6);

        $countSixMonth = PersonalHasInv::where('inv_id', $id)
            ->whereBetween('created_at', [$sixMonthsAgo, $now])
            ->count();

        $deviceUser = $personal_data;
        $deviceUserOrg = $personal_data ? \App\Models\Department::find($personal_data->org) : null;
        $deviceUserPrefix = $personal_data ? Prefix::find($personal_data->prefix) : null;

        return view('inventorys.profile', compact(
            'inv',
            'prefix',
            'personal',
            'deviceUser',
            'deviceUserOrg',
            'deviceUserPrefix',
            'medfix_status',
            'medfix_status2',
            'medfixs',
            'repair',
            'issues',
            'solvings',
            'historys',
            'qu',
            'repairsByIssue',
            'totalRepairs',
            'countSixMonth'
        ));
    }

    // ==========================================================
    // ประเภทสินทรัพย์ 3 กลุ่ม (สาย สอ. 14 รายการ / คอมพิวเตอร์อื่นๆ / อื่นๆ)
    // ==========================================================

    /**
     * ตัวเลือกประเภทในฟอร์ม จัดตามกลุ่ม — key = เลขกลุ่ม (0 = ประเภทเดิมที่รอจัดกลุ่ม ใช้ตอนแก้ไขเท่านั้น)
     */
    /**
     * ช่องวันที่ติดตั้งกรอกเป็น พ.ศ. (วว/ดด/ปปปป) → แปลงเป็น Y-m-d (ค.ศ.) ก่อนตรวจ (2.9.0)
     * รูปแบบผิด → error ภาษาไทยที่ช่องนี้
     */
    private function normalizeSetupYear(Request $request): void
    {
        if (!$request->has('inv_setup_year')) {
            return;
        }
        $date = beInputToDate($request->input('inv_setup_year'));
        if ($date === false) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'inv_setup_year' => 'วันที่ติดตั้งต้องเป็น วว/ดด/ปปปป (ปี พ.ศ.) เช่น 15/03/2567',
            ]);
        }
        $request->merge(['inv_setup_year' => $date]);
    }

    private function typeOptions(?int $currentTypeId = null)
    {
        $groups = Inventory_type::selectable()->get()->groupBy(fn ($t) => (int) $t->type_group);

        if ($currentTypeId) {
            $current = Inventory_type::find($currentTypeId);
            if ($current && !$current->is_active) {
                $groups->put(0, collect([$current]));
            }
        }

        return $groups;
    }

    /** เลือกได้เฉพาะประเภทที่เปิดใช้ — ตอนแก้ไขยอมให้คงประเภทเดิม (ที่ปิดแล้ว) ไว้ได้ */
    private function typeRule(?int $currentTypeId = null): array
    {
        return [
            'required',
            'integer',
            Rule::exists('inventory_type', 'id')->where(function ($q) use ($currentTypeId) {
                $q->where('is_active', true);
                if ($currentTypeId) {
                    $q->orWhere('id', $currentTypeId);
                }
            }),
        ];
    }

    /** ประเภท "อื่นๆ (ระบุ)" ต้องกรอกข้อความ — ประเภทอื่นล้างข้อความทิ้ง */
    private function withTypeOther(array $data): array
    {
        $type = Inventory_type::find($data['inv_type']);
        $other = trim((string) ($data['inv_type_other'] ?? ''));

        if ($type && $type->isOther()) {
            if ($other === '') {
                throw ValidationException::withMessages(['inv_type_other' => 'กรุณาระบุประเภทสินทรัพย์ (เมื่อเลือก "อื่นๆ")']);
            }
            $data['inv_type_other'] = $other;
        } else {
            $data['inv_type_other'] = null;
        }

        return $data;
    }
}
