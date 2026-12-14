<?php

use App\Http\Controllers\ViewController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\InvController;
use App\Http\Controllers\InventoryTypeRegroupController;
use App\Http\Controllers\InventoryImportController;
use App\Http\Controllers\NetworkDiagramController;
use App\Http\Controllers\UserPermissionController;
use App\Http\Controllers\InventoryBrandController;
use App\Http\Controllers\MedfixController;
use App\Http\Controllers\IssueController;
use App\Http\Controllers\SolvingController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\LineController;
use App\Http\Controllers\ChartController;


Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

// ยืนยันตัวตนขั้นที่ 2 — รหัส OTP 6 หลักจาก Google Authenticator (swc-authenticator)
Route::get('/login/otp', [AuthController::class, 'showOtp'])->name('otp.show');
Route::post('/login/otp', [AuthController::class, 'verifyOtp'])->name('otp.verify')->middleware('throttle:20,1');
Route::post('/login/otp/cancel', [AuthController::class, 'cancelOtp'])->name('otp.cancel');
Route::get('/tutorial', function () { return view('tutorial');});

///////////////////// Line_OA — ปิดไว้ (2026-12-04): ไม่ได้ใช้งาน และเดิมไม่ต้องล็อกอิน/ไม่ตรวจลายเซ็น LINE
// ทำให้คนนอกสั่งเซิร์ฟเวอร์ยิงออกไปข้างนอกได้ (Red team R19) — ถ้าจะเปิดใหม่ต้องเพิ่มตรวจ X-Line-Signature ก่อน
// Route::post('/line/webhook', [LineController::class, 'webhook']);


// Line Notify — ปิดไว้ (2026-12-04): ไม่ได้ใช้งาน และเดิมไม่ต้องล็อกอิน (Red team R19)
// Route::post('/notify', [App\Http\Controllers\NotifyController::class, 'send']);


Route::group(['middleware' => ['auth']], function () {
    // ค้นหาหน่วย (ใช้ในฟอร์มที่ล็อกอินแล้วเท่านั้น) — เดิมอยู่นอก auth ทำให้คนนอกดึงผังหน่วยได้
    Route::get('/departments/search', [DepartmentController::class, 'search'])->name('departments.search');

    ///////////////////// Repair
    Route::get('/inventory_search', [MedfixController::class, 'search'])->name('inventory_search')->middleware(['role:user']);
    Route::post('/inventory_search', [MedfixController::class, 'search_sm'])->name('inventory_search_sm')->middleware(['role:user']);
    Route::post('/regismedfix', [MedfixController::class, 'regismedfix'])->name('regismedfix')->middleware(['role:user']);
    Route::put('/storemedfix/{id}', [MedfixController::class, 'store'])->name('storemedfix')->middleware(['role:user']);
    Route::get('/inventory/{id}', [InvController::class, 'profile'])->name('inventory')->middleware(['role:user']);
    Route::get('/medfix', [MedfixController::class, 'index'])->name('medfix')->middleware(['role:admin']);
    Route::put('/closejob/{id}', [MedfixController::class, 'closejob'])->name('closejob')->middleware(['role:admin']);
    Route::delete('/medfix_destroy/{id}', [MedfixController::class, 'destroy'])->name('medfix.destroy')->middleware(['role:admin']);

    ///////////////////// Dashbaord
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard')->middleware(['role:admin']);
    Route::get('/charts/inventory-by-org-type', [DashboardController::class, 'inventoryByOrgType'])
        ->name('charts.inventory.byOrgType')->middleware(['role:admin']);

    Route::get('/dashboard/inv-type-counts', [\App\Http\Controllers\DashboardController::class, 'invTypeCounts'])
    ->name('dashboard.invTypeCounts')->middleware(['role:admin']);
        // AJAX: จำนวนอุปกรณ์แยกตาม "ประเภท" ของหน่วยงานที่เลือก

    Route::get('/dashboard/repairs/filter', [DashboardController::class, 'filterRepairs'])
     ->name('dashboard.repairs.filter')->middleware(['role:admin']);
        // AJAX: จำนวนอุปกรณ์แยกตาม "ประเภท" ของหน่วยงานที่เลือก

    ///////////////////// project
    // โครงการจัดซื้อเป็น "หัวข้อใหญ่" — admin ดูรายการได้อย่างเดียว เพิ่ม/แก้/ลบได้เฉพาะ superadmin (ตามโฟลว์ระบบ 2026-12-04)
    Route::get('/projects_index', [ProjectController::class, 'index'])->name('project.index')->middleware(['role:admin']);
    Route::get('/projects_create', [ProjectController::class, 'create'])->name('projects.create')->middleware(['role:superadmin']);
    //Route::post('/projects_store', [ProjectController::class, 'store'])->name('projects.store')->middleware(['role:admin']);
    Route::get('/projects_edit', [ProjectController::class, 'edit'])->name('projects.edit')->middleware(['role:superadmin']);
    Route::get('/projects/{id}/delete', [ProjectController::class, 'delete'])->name('projects.delete')->middleware(['role:superadmin']);
    Route::delete('/projects_confirm/{id}', [ProjectController::class, 'confirm'])->name('projects.confirm')->middleware(['role:superadmin']);
    Route::put('/projects_update', [ProjectController::class, 'update'])->name('projects.update')->middleware(['role:superadmin']);
    Route::delete('/projects_destroy', [ProjectController::class, 'destroy'])->name('projects.destroy')->middleware(['role:superadmin']);
    // route resource ต้องกันสิทธิ์เหมือน route อื่น — เดิมไม่มี ทำให้ role user สร้าง/แก้/ลบโครงการได้
    // ลำดับสำคัญ: ต้องลงทะเบียน /projects/create ก่อน /projects/{project} ไม่งั้น "create" จะถูกมองเป็น id
    Route::get('/projects/{project}/file', [ProjectController::class, 'file'])->name('projects.file')->whereNumber('project')->middleware(['role:admin']); // 2.12.6
    Route::resource('projects', ProjectController::class)->except(['index', 'show'])->middleware(['role:superadmin']);
    Route::resource('projects', ProjectController::class)->only(['index', 'show'])->middleware(['role:admin']);

    ///////////////////// Inventory
    Route::get('/inventorys_index', [InvController::class, 'index'])->name('inventorys.index')->middleware(['role:admin']);
    Route::get('/inventorys_create', [InvController::class, 'create'])->name('inventorys.create')->middleware(['role:admin']);
    Route::post('/inventorys_store', [InvController::class, 'store'])->name('inventorys.store')->middleware(['role:admin']);
    Route::get('/inventorys_show', [InvController::class, 'show'])->name('inventorys.show')->middleware(['role:admin']);
    Route::get('/inventorys_edit', [InvController::class, 'edit'])->name('inventorys.edit')->middleware(['role:admin']);
    Route::get('/inventorys/{id}/qr', [InvController::class, 'showqr'])->name('inventorys.qr')->middleware(['role:admin']);
    Route::get('/inventorys/{id}/qr2', [InvController::class, 'showqr2'])->name('inventorys.qr2')->middleware(['role:admin']);
    Route::match(['get', 'post'], '/inventorys/mulqr', [InvController::class, 'showmulqr'])->name('inventorys.mulqr')->middleware(['role:admin']);
    Route::put('/inventorys_update', [InvController::class, 'update'])->name('inventorys.update')->middleware(['role:admin']);
    Route::delete('/inventorys_destroy', [InvController::class, 'destroy'])->name('inventorys.destroy')->middleware(['role:admin']);
    // เช่นเดียวกัน — เดิม role user ที่มี role หน่วยเพิ่ม/ลบครุภัณฑ์ผ่าน /inventorys ได้โดยไม่ต้องเป็น admin
    Route::resource('inventorys', InvController::class)->middleware(['role:admin']);


    ///////////////////// จัดกลุ่มประเภทสินทรัพย์ (ประเภทเดิม → 3 กลุ่มใหม่) — superadmin เท่านั้น (2026-12-04)
    Route::get('/inventory_duplicates', [\App\Http\Controllers\InventoryDuplicateController::class, 'index'])->name('inventory_duplicates.index')->middleware(['role:superadmin']); // 2.14.0
    Route::get('/inventory_types/regroup', [InventoryTypeRegroupController::class, 'index'])->name('inventory_types.regroup')->middleware(['role:superadmin']);
    Route::post('/inventory_types/regroup', [InventoryTypeRegroupController::class, 'apply'])->name('inventory_types.regroup.apply')->middleware(['role:superadmin']);

    ///////////////////// ผังเครือข่าย — admin จัดการของหน่วยตัวเอง, superadmin ทุกหน่วย (2026-12-04)
    Route::middleware(['role:admin|superadmin'])->group(function () {
        Route::get('/network_diagrams', [NetworkDiagramController::class, 'index'])->name('network_diagrams.index');
        Route::get('/network_diagrams/create', [NetworkDiagramController::class, 'create'])->name('network_diagrams.create');
        Route::post('/network_diagrams', [NetworkDiagramController::class, 'store'])->name('network_diagrams.store');
        Route::get('/network_diagrams/{id}/edit', [NetworkDiagramController::class, 'edit'])->name('network_diagrams.edit')->whereNumber('id');
        Route::put('/network_diagrams/{id}', [NetworkDiagramController::class, 'update'])->name('network_diagrams.update')->whereNumber('id');
        Route::delete('/network_diagrams/{id}', [NetworkDiagramController::class, 'destroy'])->name('network_diagrams.destroy')->whereNumber('id');
        Route::get('/network_diagrams/{id}/file', [NetworkDiagramController::class, 'file'])->name('network_diagrams.file')->whereNumber('id');
    });

    ///////////////////// นำเข้าไฟล์สำรวจคอมพิวเตอร์ (จับคู่ + อัปเดต/เพิ่ม ไม่ลบ) — superadmin เท่านั้น (2026-12-04)
    Route::middleware(['role:superadmin'])->group(function () {
        Route::get('/inventory_import', [InventoryImportController::class, 'index'])->name('inventory_import.index');
        Route::post('/inventory_import', [InventoryImportController::class, 'upload'])->name('inventory_import.upload');
        Route::get('/inventory_import/template', [InventoryImportController::class, 'template'])->name('inventory_import.template');
        Route::get('/inventory_import/{token}', [InventoryImportController::class, 'preview'])->name('inventory_import.preview')->whereUuid('token');
        Route::post('/inventory_import/{token}/units', [InventoryImportController::class, 'units'])->name('inventory_import.units')->whereUuid('token');
        Route::post('/inventory_import/{token}/mapping', [InventoryImportController::class, 'mapping'])->name('inventory_import.mapping')->whereUuid('token'); // 2.13.0
        Route::post('/inventory_import/{token}/apply', [InventoryImportController::class, 'apply'])->name('inventory_import.apply')->whereUuid('token');
        Route::post('/inventory_import/{token}/check', [InventoryImportController::class, 'check'])->name('inventory_import.check')->whereUuid('token');
    });

    ///////////////////// Brands — ข้อมูลตั้งต้นที่ทุกหน่วยใช้ร่วมกัน จัดการได้เฉพาะ superadmin (2026-12-04)
    Route::get('/inventory_brands_create', [InventoryBrandController::class, 'create'])->name('inventory_brands.create')->middleware(['role:superadmin']);
    Route::post('/inventory_brands', [InventoryBrandController::class, 'store'])->name('inventory_brands.store')->middleware(['role:superadmin']);
    Route::put('/inventory_brands_update/{id}', [InventoryBrandController::class, 'update'])->name('inventory_brands.update')->middleware(['role:superadmin']);
    Route::delete('/inventory_brands_destroy/{id}', [InventoryBrandController::class, 'destroy'])->name('inventory_brands.destroy')->middleware(['role:superadmin']);


    ///////////////////// issue — จัดการได้เฉพาะ superadmin (2026-12-04)
    Route::get('/problem_issue_create', [IssueController::class, 'create'])->name('problem_issue.create')->middleware(['role:superadmin']);
    Route::post('/problem_issue_store', [IssueController::class, 'store'])->name('problem_issue.store')->middleware(['role:superadmin']);
    Route::put('/problem_issue_update/{id}', [IssueController::class, 'update'])->name('problem_issue.update')->middleware(['role:superadmin']);
    Route::delete('/problem_issue_destroy/{id}', [IssueController::class, 'destroy'])->name('problem_issue.destroy')->middleware(['role:superadmin']);


    ///////////////////// solving — จัดการได้เฉพาะ superadmin (2026-12-04)
    Route::get('/problem_solving_create', [SolvingController::class, 'create'])->name('problem_solving.create')->middleware(['role:superadmin']);
    Route::post('/problem_solving_store', [SolvingController::class, 'store'])->name('problem_solving.store')->middleware(['role:superadmin']);
    Route::put('/problem_solving_update/{id}', [SolvingController::class, 'update'])->name('problem_solving.update')->middleware(['role:superadmin']);
    Route::delete('/problem_solving_destroy/{id}', [SolvingController::class, 'destroy'])->name('problem_solving.destroy')->middleware(['role:superadmin']);


    /////////////////////department
    Route::get('department.create', [DepartmentController::class, 'create'])->name('department.create')->middleware(['role:superadmin']);
    Route::post('department.store', [DepartmentController::class, 'store'])->name('department.store')->middleware(['role:superadmin']);
    Route::put('/department_update/{id}', [DepartmentController::class, 'update'])->name('department.update')->middleware(['role:superadmin']);
    Route::delete('/department_destroy/{id}', [DepartmentController::class, 'destroy'])->name('department.destroy')->middleware(['role:superadmin']);


    /////////////////////permission and role
    Route::get('users/permission', [UserPermissionController::class, 'index'])->name('users.permissions.index')->middleware(['role:superadmin']);
    Route::get('users/{user}/permission', [UserPermissionController::class, 'edit'])->name('users.permissions.edit')->middleware(['role:superadmin']);
    Route::post('users/{user}/permission', [UserPermissionController::class, 'update'])->name('users.permissions.update')->middleware(['role:superadmin']);


    ///////////////////// 2.12.5 สวมสิทธิ์บัญชีทดสอบ QA (superadmin → บัญชี qa-test-* เท่านั้น)
    Route::post('/qa/impersonate/{user}', [\App\Http\Controllers\QaImpersonateController::class, 'start'])
        ->name('qa.impersonate')->whereNumber('user')->middleware(['role:superadmin']);
    Route::post('/qa/leave', [\App\Http\Controllers\QaImpersonateController::class, 'leave'])->name('qa.leave');


    ///////////////////// User not have Permission
    Route::get('/404notpermission', function () {
        return view('users.notpermission');
    })->name('users.notpermission');


    ///////////////////// logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth:sanctum');

});
