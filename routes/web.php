<?php

use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\OperatorAuthController;
use App\Http\Controllers\Auth\OperatorPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\Master\MasterBomController;
use App\Http\Controllers\Master\MasterCrudController;
use App\Http\Controllers\Master\MasterProductController;
use App\Http\Controllers\Master\MasterResourceController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

// Public landing
Route::get('/', [WelcomeController::class, 'index'])->name('welcome');
Route::get('/welcome', [WelcomeController::class, 'index']);
Route::get('/welcome/index', [WelcomeController::class, 'index']);

// Admin / Staff Auth
Route::get('/login_control', [AdminAuthController::class, 'create'])->name('admin.login');
Route::get('/login_control/index', [AdminAuthController::class, 'create']);
Route::post('/login_control', [AdminAuthController::class, 'store']);
Route::post('/login_control/index', [AdminAuthController::class, 'store']);
Route::match(['get', 'post'], '/login_control/logout', [AdminAuthController::class, 'destroy'])->name('admin.logout');
Route::post('/login_control/getDataDetail/{table}/{where}', [LookupController::class, 'adminLoginDetail']);

// Operator Auth & Public Divisi Lookup
Route::get('/login_op', [OperatorAuthController::class, 'create'])->name('operator.login');
Route::get('/login_op/index', [OperatorAuthController::class, 'create']);
Route::post('/login_op/ceklogin', [OperatorAuthController::class, 'store']);
Route::match(['get', 'post'], '/login_op/logout', [OperatorAuthController::class, 'destroy'])->name('operator.logout');
Route::post('/c_operator/getDataDetail/{table}/{where}', [LookupController::class, 'operatorDetail']);

// Operator Password (operator guard)
Route::middleware('auth:operator')->group(function (): void {
    Route::get('/login_op/change_password', [OperatorPasswordController::class, 'edit']);
    Route::post('/login_op/change_passwordAct/{id?}', [OperatorPasswordController::class, 'update']);
});

// Admin Authenticated Area (Dashboard + Master Data)
Route::middleware('auth:admin')->group(function (): void {
    Route::match(['get', 'post'], '/c_new/home', [DashboardController::class, 'index'])->name('dashboard');

    // Generic allowlisted CRUD gateway for c_new
    Route::post('/c_new/Add/{table}/{redirect}', [MasterCrudController::class, 'add']);
    Route::post('/c_new/Edit/{table}/{redirect}', [MasterCrudController::class, 'edit']);
    Route::match(['get', 'post', 'delete'], '/c_new/Delete/{redirect}/{table}/{where}/{id}', [MasterCrudController::class, 'delete'])
        ->where('id', '.*');

    // Master Product
    Route::match(['get', 'post'], '/c_new/master_product', [MasterProductController::class, 'index']);
    Route::match(['get', 'post'], '/c_new/search_master_product', [MasterProductController::class, 'index']);
    Route::get('/c_new/master_productAct/{table?}/{where?}/{id?}', [MasterProductController::class, 'form']);
    Route::get('/c_new/edit_master_product/{id}', [MasterProductController::class, 'edit']);
    Route::post('/c_new/update_master_product', [MasterProductController::class, 'update']);
    Route::match(['get', 'post', 'delete'], '/c_new/delete_master_product/{id}', [MasterProductController::class, 'destroy']);
    Route::post('/c_new/add_table_show', [MasterProductController::class, 'addTableShow']);
    Route::post('/c_new/cek_kode_product', [MasterProductController::class, 'checkDuplicate']);
    Route::post('/c_new/update_discontinue_status', [MasterProductController::class, 'updateDiscontinue']);

    // Master BOM
    Route::get('/c_new/master_bom', [MasterBomController::class, 'index']);
    Route::get('/c_new/master_bomAct', [MasterBomController::class, 'create']);
    Route::post('/c_new/add_bom', [MasterBomController::class, 'store']);
    Route::get('/c_new/edit_master_bom/{id}', [MasterBomController::class, 'edit']);
    Route::post('/c_new/update_master_bom', [MasterBomController::class, 'update']);
    Route::match(['get', 'post', 'delete'], '/c_new/delete_master_bom/{id}', [MasterBomController::class, 'destroy']);
    Route::post('/c_new/get_kodeProductRelease', [MasterBomController::class, 'productReleaseLookup']);
    Route::get('/c_new/getMax_bom', [MasterBomController::class, 'maxBom']);
    Route::post('/c_new/cek_bom_by_product', [MasterBomController::class, 'checkDuplicate']);
    Route::post('/c_new/update_bom_discontinue_status', [MasterBomController::class, 'updateDiscontinue']);

    // Master Machines, Operators, Defects, Users, Work Days, Targets, Supply, Cutting Tools
    Route::get('/c_new/master_mesin', [MasterResourceController::class, 'machines']);
    Route::get('/c_new/master_mesinAct/{identifikasi}/{table?}/{where?}/{id?}', [MasterResourceController::class, 'machineForm']);
    Route::get('/c_new/master_namamesinAct/{identifikasi}/{table?}/{where?}/{id?}', [MasterResourceController::class, 'machineNameForm']);

    Route::get('/c_new/master_op', [MasterResourceController::class, 'operators']);
    Route::get('/c_new/master_opAct/{table?}/{where?}/{id?}', [MasterResourceController::class, 'operatorForm']);

    Route::get('/c_new/master_defect', [MasterResourceController::class, 'defects']);
    Route::get('/c_new/master_defectAct/{table?}/{where?}/{id?}', [MasterResourceController::class, 'defectForm']);
    Route::post('/c_new/add_kategori_defect', [MasterResourceController::class, 'addDefectCategory']);
    Route::match(['get', 'post', 'delete'], '/c_new/delete_kategori_defect/{id}', [MasterResourceController::class, 'deleteDefectCategory']);
    Route::get('/c_new/get_kategori_defect', [MasterResourceController::class, 'listDefectCategories']);

    Route::get('/c_new/master_user', [MasterResourceController::class, 'users']);
    Route::get('/c_new/master_userAct/{table?}/{where?}/{id?}', [MasterResourceController::class, 'userForm']);

    Route::get('/c_new/master_work_days', [MasterResourceController::class, 'workDays']);
    Route::get('/c_new/master_work_daysAct/{table?}/{where?}/{id?}', [MasterResourceController::class, 'workDaysForm']);

    Route::get('/c_new/master_target_produksi', [MasterResourceController::class, 'targetProduksi']);
    Route::get('/c_new/master_target_produksiAct/{table?}/{where?}/{id?}', [MasterResourceController::class, 'targetProduksiForm']);

    Route::get('/c_new/master_target_ppm', [MasterResourceController::class, 'targetPpm']);
    Route::get('/c_new/master_target_ppmAct/{table?}/{where?}/{id?}', [MasterResourceController::class, 'targetPpmForm']);

    Route::get('/c_new/master_f_cost', [MasterResourceController::class, 'fCostTarget']);
    Route::get('/c_new/master_f_costAct/{table?}/{where?}/{id?}', [MasterResourceController::class, 'fCostTargetForm']);

    Route::get('/c_new/master_supply', [MasterResourceController::class, 'supply']);
    Route::get('/c_new/master_supplyAct/{table?}/{where?}/{id?}', [MasterResourceController::class, 'supplyForm']);
    Route::get('/c_new/edit_master_supply/{id}', [MasterResourceController::class, 'editSupply'])->where('id', '.*');
    Route::post('/c_new/update_master_supply', [MasterResourceController::class, 'updateSupply']);

    // Redirect aliases from legacy master_turunan_material* -> master_supply*
    Route::redirect('/c_new/master_turunan_material', '/c_new/master_supply', 302);
    Route::redirect('/c_new/master_turunan_materialAct', '/c_new/master_supplyAct', 302);
    Route::get('/c_new/edit_master_turunan_material/{id}', fn (string $id) => redirect('/c_new/edit_master_supply/'.trim(ltrim($id, '/'))));
    Route::post('/c_new/update_master_turunan_material', [MasterResourceController::class, 'updateSupply']);

    // Master Cutting Tools
    Route::get('/c_new/cutting_tools', [MasterResourceController::class, 'cuttingTools']);
    Route::post('/c_new/add_cutting_tool', [MasterResourceController::class, 'addCuttingTool']);
    Route::get('/c_new/edit_cutting_tool/{id}', [MasterResourceController::class, 'editCuttingTool']);
    Route::post('/c_new/update_cutting_tool', [MasterResourceController::class, 'updateCuttingTool']);
    Route::match(['get', 'post', 'delete'], '/c_new/delete_cutting_tool/{id}', [MasterResourceController::class, 'deleteCuttingTool']);

    // Machine plan lookup (admin auth)
    Route::post('/c_machine/getPlanforMachineToday/{table}/{where}', [LookupController::class, 'machinePlan']);
});
