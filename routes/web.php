<?php

use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\OperatorAuthController;
use App\Http\Controllers\Auth\OperatorPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Dpr\DprController;
use App\Http\Controllers\Dpr\DprDetailController;
use App\Http\Controllers\Dpr\DprVerificationController;
use App\Http\Controllers\Export\ExportController;
use App\Http\Controllers\Import\ImportCsvController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\Master\MasterBomController;
use App\Http\Controllers\Master\MasterCrudController;
use App\Http\Controllers\Master\MasterProductController;
use App\Http\Controllers\Master\MasterResourceController;
use App\Http\Controllers\Operations\InventoryController;
use App\Http\Controllers\Operations\MachineController;
use App\Http\Controllers\Operations\MaterialTransactionController;
use App\Http\Controllers\Operations\ProductionPlanController;
use App\Http\Controllers\Operations\RunnerController;
use App\Http\Controllers\Operations\SchedulerController;
use App\Http\Controllers\Operations\TransaksiController;
use App\Http\Controllers\Operator\OperatorDprController;
use App\Http\Controllers\Operator\OperatorLookupController;
use App\Http\Controllers\Operator\OperatorPortalController;
use App\Http\Controllers\Reports\DprReportController;
use App\Http\Controllers\Reports\GlobalReportController;
use App\Http\Controllers\Reports\LosstimeTargetController;
use App\Http\Controllers\Reports\ProductivityReportController;
use App\Http\Controllers\Sync\PwaSyncController;
use App\Http\Controllers\Sync\SyncQueueController;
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

// Operator Auth & Public Divisi Lookup + Guest-safe PWA endpoints
Route::get('/login_op', [OperatorAuthController::class, 'create'])->name('operator.login');
Route::get('/login_op/index', [OperatorAuthController::class, 'create']);
Route::post('/login_op/ceklogin', [OperatorAuthController::class, 'store']);
Route::match(['get', 'post'], '/login_op/logout', [OperatorAuthController::class, 'destroy'])->name('operator.logout');
Route::post('/c_operator/getDataDetail/{table}/{where}', [LookupController::class, 'operatorDetail']);
Route::get('/login_op/pwa_reference_data', [PwaSyncController::class, 'referenceData']);
Route::get('/login_op/pwa_session_ping', [PwaSyncController::class, 'sessionPing']);

// PWA Async Sync Enqueue (checks operator or admin guard internally -> 401 JSON if guest)
Route::post('/api/Sync/submit', [PwaSyncController::class, 'submit']);

// Loopback-only Sync Queue Drain & TMS Scheduler Hardware Bridge
Route::middleware('local.only')->group(function (): void {
    Route::match(['get', 'post'], '/c_sync/queue_drain', [SyncQueueController::class, 'drain']);
    Route::match(['get', 'post'], '/c_scheduler/ping', [SchedulerController::class, 'ping']);
    Route::match(['get', 'post'], '/c_scheduler/send_notif_controller_edit/{id}', [SchedulerController::class, 'sendNotifControllerEdit']);
    Route::match(['get', 'post'], '/c_scheduler/ping_ori', [SchedulerController::class, 'pingOri']);
});

// Dual-Auth Operator / Admin Lookups & Autocompletes
Route::middleware('auth.any:admin,operator')->group(function (): void {
    Route::get('/c_operator/get_autocomplete', [OperatorLookupController::class, 'bom']);
    Route::post('/c_operator/getdatabomMesinDPR', [OperatorLookupController::class, 'bomMachines']);
    Route::post('/c_operator/getdataRelease', [OperatorLookupController::class, 'release']);
    Route::match(['get', 'post'], '/c_operator/showRelease/{id}', [OperatorLookupController::class, 'releaseItems']);
    Route::match(['get', 'post'], '/c_operator/showRelease_edit/{id}', [OperatorLookupController::class, 'releaseItemsEdit']);
    Route::get('/c_operator/get_autocompleteDefect', [OperatorLookupController::class, 'defect']);
    Route::get('/c_operator/get_autocompleteLosstime', [OperatorLookupController::class, 'losstime']);
    Route::post('/c_operator/check_prod_plan', [OperatorLookupController::class, 'prodPlan']);
    Route::get('/c_dpr/get_autocomplete_cutting_tools', [OperatorLookupController::class, 'cuttingTools']);
});

// Operator Authenticated Area (Portal, Input DPR, PWA, Receipt, List, Password)
Route::middleware('auth:operator')->group(function (): void {
    Route::get('/login_op/input', [OperatorPortalController::class, 'menu'])->name('operator.menu');
    Route::get('/login_op/input_mesin', [OperatorPortalController::class, 'inputMesin']);
    Route::get('/login_op/input_dpr', [OperatorDprController::class, 'create']);
    Route::get('/login_op/input_dpr_pwa', [OperatorDprController::class, 'createPwa']);
    Route::get('/login_op/list_dpr', [OperatorDprController::class, 'index']);
    Route::get('/login_op/view_dpr_detail/{id_production}', [OperatorDprController::class, 'show']);
    Route::post('/c_operator/add', [OperatorDprController::class, 'store']);
    Route::get('/c_operator/hasil_input/{id_production}', [OperatorDprController::class, 'receipt']);
    Route::get('/login_op/change_password', [OperatorPasswordController::class, 'edit']);
    Route::post('/login_op/change_passwordAct/{id?}', [OperatorPasswordController::class, 'update']);
});

// Admin Authenticated Area (Dashboard + Master Data)
Route::middleware('auth:admin')->group(function (): void {
    Route::match(['get', 'post'], '/c_new/home', [DashboardController::class, 'index'])->name('dashboard');

    // Generic allowlisted CRUD gateway for c_new (admin / management roles only)
    Route::middleware('admin.role:admin,kanit,kadiv,kasie,kadept,staff')->group(function (): void {
        Route::post('/c_new/Add/{table}/{redirect}', [MasterCrudController::class, 'add']);
        Route::post('/c_new/Edit/{table}/{redirect}', [MasterCrudController::class, 'edit']);
        Route::match(['get', 'post', 'delete'], '/c_new/Delete/{redirect}/{table}/{where}/{id}', [MasterCrudController::class, 'delete'])
            ->where('id', '.*');
    });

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

    // Subpath-safe redirect aliases from legacy master_turunan_material* -> master_supply*
    Route::get('/c_new/master_turunan_material', fn () => redirect()->to(url('/c_new/master_supply')));
    Route::get('/c_new/master_turunan_materialAct/{table?}/{where?}/{id?}', function (?string $table = null, ?string $where = null, ?string $id = null) {
        $segments = array_values(array_filter([$table, $where, $id], static fn (?string $s): bool => $s !== null && $s !== ''));
        $suffix = $segments !== [] ? '/'.implode('/', array_map('rawurlencode', $segments)) : '';

        return redirect()->to(url('/c_new/master_supplyAct'.$suffix));
    })->where('id', '.*');
    Route::get('/c_new/edit_master_turunan_material/{id}', fn (string $id) => redirect()->to(url('/c_new/edit_master_supply/'.trim(ltrim($id, '/')))))->where('id', '.*');
    Route::post('/c_new/update_master_turunan_material', [MasterResourceController::class, 'updateSupply']);

    // Master Cutting Tools
    Route::get('/c_new/cutting_tools', [MasterResourceController::class, 'cuttingTools']);
    Route::post('/c_new/add_cutting_tool', [MasterResourceController::class, 'addCuttingTool']);
    Route::get('/c_new/edit_cutting_tool/{id}', [MasterResourceController::class, 'editCuttingTool']);
    Route::post('/c_new/update_cutting_tool', [MasterResourceController::class, 'updateCuttingTool']);
    Route::match(['get', 'post', 'delete'], '/c_new/delete_cutting_tool/{id}', [MasterResourceController::class, 'deleteCuttingTool']);

    // Machine plan lookup (admin auth)
    Route::post('/c_machine/getPlanforMachineToday/{table}/{where}', [LookupController::class, 'machinePlan']);

    // Supervisor Sync Duplicate Review
    Route::get('/c_sync/duplicate_review', [SyncQueueController::class, 'duplicateReview']);
    Route::post('/c_sync/approve_duplicate/{id}', [SyncQueueController::class, 'approveDuplicate']);
    Route::post('/c_sync/reject_duplicate/{id}', [SyncQueueController::class, 'rejectDuplicate']);

    // DPR CRUD, Inline NG/LT Details, and Verifications
    Route::match(['get', 'post'], '/c_dpr/dpr', [DprController::class, 'index']);
    Route::get('/c_dpr/add_dpr', [DprController::class, 'create']);
    Route::post('/c_dpr/add', [DprController::class, 'store']);
    Route::get('/c_dpr/view_dpr/{id_production}', [DprController::class, 'show']);
    Route::get('/c_new/view_production_reporting_op/{id_production}', [DprController::class, 'show']);
    Route::get('/c_new/edit_production_reporting_op/{id_production}', [DprController::class, 'edit']);
    Route::post('/c_new/edit_dpr_online', [DprController::class, 'update']);
    Route::match(['get', 'post', 'delete'], '/c_new/del_production_reporting_op/{id_production}', [DprController::class, 'destroy']);

    Route::post('/c_new/add_table_ng', [DprDetailController::class, 'addNg']);
    Route::post('/c_new/add_table_lt', [DprDetailController::class, 'addLt']);
    Route::get('/c_new/loadNG/{id_production}', [DprDetailController::class, 'loadNg']);
    Route::get('/c_new/loadLT/{id_production}', [DprDetailController::class, 'loadLt']);
    Route::match(['get', 'post', 'delete'], '/c_new/delete_detail_dl/{id_dl}/{id_production}/{type}', [DprDetailController::class, 'destroy']);

    Route::match(['get', 'post'], '/c_dpr/update_verif_kanit/{id}', [DprVerificationController::class, 'verifyKanit']);
    Route::match(['get', 'post'], '/c_dpr/verifikasi_dpr_by_kasi', [DprVerificationController::class, 'indexKasi']);
    Route::post('/c_dpr/edit_verif_bykasi', [DprVerificationController::class, 'verifyKasi']);

    // Exports (.xlsx & CSV)
    Route::match(['get', 'post'], '/c_export', [ExportController::class, 'index']);
    Route::match(['get', 'post'], '/c_export/index', [ExportController::class, 'index']);
    Route::get('/c_export/view_month_data/{month?}/{year?}/{shift?}', [ExportController::class, 'viewMonthData']);

    // CSV Import
    Route::get('/c_import_csv', [ImportCsvController::class, 'index']);
    Route::get('/c_import_csv/index', [ImportCsvController::class, 'index']);
    Route::post('/c_import_csv/upload_csv', [ImportCsvController::class, 'upload']);
    Route::post('/c_import_csv/process_import', [ImportCsvController::class, 'process']);
    Route::get('/c_import_csv/download_template', [ImportCsvController::class, 'downloadTemplate']);

    // DPR Reports & Printable NG Views
    Route::match(['get', 'post'], '/c_dpr/report/{jenis}/{name}', [DprReportController::class, 'report']);
    Route::match(['get', 'post'], '/c_dpr/productivity', [DprReportController::class, 'productivity']);
    Route::match(['get', 'post'], '/c_dpr/productivity_detail', [DprReportController::class, 'productivityDetail']);
    Route::match(['get', 'post'], '/c_dpr/productivity_detail_by_part_by_month', [DprReportController::class, 'productivityDetailByPartByMonth']);
    Route::get('/c_dpr/view_detail_worst_nett/{kode}/{bulan}', [DprReportController::class, 'viewDetailWorstNett']);
    Route::get('/c_dpr/view_detail_worst_gross/{kode}/{bulan}', [DprReportController::class, 'viewDetailWorstGross']);
    Route::get('/c_dpr/view_detail_bypart/{kode}/{bulan}', [DprReportController::class, 'viewDetailByPart']);
    Route::get('/c_dpr/print_ng_report', [DprReportController::class, 'printNgReport']);
    Route::get('/c_dpr/print_ng_monthly_report', [DprReportController::class, 'printNgMonthlyReport']);

    // Global Productivity Reports (C_report)
    Route::match(['get', 'post'], '/c_report/productivity', [ProductivityReportController::class, 'productivity']);
    Route::match(['get', 'post'], '/c_report/productivity_quartal', [ProductivityReportController::class, 'quartal']);
    Route::match(['get', 'post'], '/c_report/annual_productivity', [ProductivityReportController::class, 'annual']);
    Route::match(['get', 'post'], '/c_report/productivity_detail', [ProductivityReportController::class, 'detail']);
    Route::match(['get', 'post'], '/c_report/productivity_detail_by_part_by_month', [ProductivityReportController::class, 'detailByPartByMonth']);
    Route::match(['get', 'post'], '/c_report/summary_prod_by_part', [ProductivityReportController::class, 'summaryByPart']);
    Route::match(['get', 'post'], '/c_report/worst_gross_nett', [ProductivityReportController::class, 'worstGrossNett']);
    Route::match(['get', 'post'], '/c_report/productivity_by_month', [ProductivityReportController::class, 'byMonth']);
    Route::match(['get', 'post'], '/c_report/productivity_by_part_by_machine_by_month', [ProductivityReportController::class, 'byPartByMachineByMonth']);
    Route::get('/c_report/view_detail_worst_nett/{kode}/{bulan}', [ProductivityReportController::class, 'viewDetailWorstNett']);
    Route::get('/c_report/view_detail_worst_gross/{kode}/{bulan}', [ProductivityReportController::class, 'viewDetailWorstGross']);
    Route::get('/c_report/view_detail_bypart/{kode}/{bulan}', [ProductivityReportController::class, 'viewDetailByPart']);

    // Global Analytics, Defect, Loss Time, Targets, Accounting, CT, Cutting Tools, Product Monthly
    Route::match(['get', 'post'], '/c_report/sevendata', [GlobalReportController::class, 'sevendata']);
    Route::match(['get', 'post'], '/c_report/productionPPM', [GlobalReportController::class, 'productionPpm']);
    Route::match(['get', 'post'], '/c_report/production_qty_quartal', [GlobalReportController::class, 'productionQtyQuartal']);
    Route::match(['get', 'post'], '/c_report/production_qty_ppm_detail', [GlobalReportController::class, 'productionQtyPpmDetail']);
    Route::match(['get', 'post'], '/c_report/worst_defect_by_ppm', [GlobalReportController::class, 'worstDefectByPpm']);
    Route::match(['get', 'post'], '/c_report/efesiencyMesin', [GlobalReportController::class, 'efesiencyMesin']);
    Route::match(['get', 'post'], '/c_report/defect', [GlobalReportController::class, 'defect']);
    Route::get('/c_report/view_detail_ng/{kategori}/{bulan}', [GlobalReportController::class, 'viewDetailNg']);
    Route::get('/c_report/view_detail_ng_byproduct/{kode}/{tahun}/{bulan?}', [GlobalReportController::class, 'viewDetailNgByProduct']);
    Route::get('/c_report/view_detail_ng_bykategori/{nama}/{bulan}', [GlobalReportController::class, 'viewDetailNgByKategori']);
    Route::match(['get', 'post'], '/c_report/losstime', [GlobalReportController::class, 'losstime']);
    Route::get('/c_report/view_detail_lt/{kategori}/{bulan}', [GlobalReportController::class, 'viewDetailLt']);
    Route::get('/c_report/view_detail_lt_byproduct/{kode}/{bulan}', [GlobalReportController::class, 'viewDetailLtByProduct']);
    Route::get('/c_report/view_detail_lt_bykategori/{nama}/{bulan}', [GlobalReportController::class, 'viewDetailLtByKategori']);
    Route::get('/c_report/view_detail_lt_byproduct_byname/{kode}/{nama}/{bulan}', [GlobalReportController::class, 'viewDetailLtByProductByName']);
    Route::post('/c_report/target_create', [LosstimeTargetController::class, 'create']);
    Route::post('/c_report/target_update/{id}', [LosstimeTargetController::class, 'update']);
    Route::match(['post', 'delete'], '/c_report/target_delete/{id}', [LosstimeTargetController::class, 'destroy']);
    Route::post('/c_report/target_auto_copy', [LosstimeTargetController::class, 'autoCopy']);
    Route::post('/c_report/target_copy_next', [LosstimeTargetController::class, 'copyNext']);
    Route::post('/c_report/target_month_status', [LosstimeTargetController::class, 'monthStatus']);
    Route::match(['get', 'post'], '/c_report/analis', [GlobalReportController::class, 'analis']);
    Route::match(['get', 'post'], '/c_report/kanit_perform', [GlobalReportController::class, 'kanitPerform']);
    Route::get('/c_report/detail_ng/{dari}/{sampai}/{kanit}', [GlobalReportController::class, 'detailNg']);
    Route::get('/c_report/detail_lt/{dari}/{sampai}/{kanit}', [GlobalReportController::class, 'detailLt']);
    Route::match(['get', 'post'], '/c_report/report_akunting', [GlobalReportController::class, 'reportAkunting']);
    Route::match(['get', 'post'], '/c_report/report_qty_by_cust', [GlobalReportController::class, 'reportQtyByCust']);
    Route::match(['get', 'post'], '/c_report/report_qty_by_cust_yearly', [GlobalReportController::class, 'reportQtyByCustYearly']);
    Route::match(['get', 'post'], '/c_report/reportCT', [GlobalReportController::class, 'reportCt']);
    Route::match(['get', 'post'], '/c_report/reportCTDetail', [GlobalReportController::class, 'reportCtDetail']);
    Route::match(['get', 'post'], '/c_report/cutting_tool', [GlobalReportController::class, 'cuttingTool']);
    Route::match(['get', 'post'], '/c_report/report_daily_ok', [GlobalReportController::class, 'reportDailyOk']);
    Route::match(['get', 'post'], '/c_report/report_product_monthly', [GlobalReportController::class, 'reportProductMonthly']);
    Route::get('/c_report/report_product_monthly_export', [GlobalReportController::class, 'reportProductMonthlyExport']);

    // Operations: Machine Monitoring & Manpower (C_machine)
    Route::match(['get', 'post'], '/c_machine', [MachineController::class, 'index']);
    Route::match(['get', 'post'], '/c_machine/index', [MachineController::class, 'index']);
    Route::match(['get', 'post'], '/c_machine/machine_use', [MachineController::class, 'machineUse']);
    Route::match(['get', 'post'], '/c_machine/layar', [MachineController::class, 'layar']);
    Route::get('/c_machine/view_detail_layar/{tanggal}/{no_mesin}', [MachineController::class, 'viewDetailLayar']);
    Route::match(['get', 'post'], '/c_machine/addNew', [MachineController::class, 'addNew']);
    Route::get('/c_machine/add_family_mold', [MachineController::class, 'addFamilyMold']);
    Route::post('/c_machine/add', [MachineController::class, 'store']);
    Route::post('/c_machine/add_fm', [MachineController::class, 'storeFamilyMold']);
    Route::post('/c_machine/add_totalMP', [MachineController::class, 'storeTotalMp']);
    Route::match(['get', 'post'], '/c_machine/copy', [MachineController::class, 'copy']);
    Route::get('/c_machine/edit/{id}', [MachineController::class, 'edit']);
    Route::post('/c_machine/edit_proses/{id}', [MachineController::class, 'update']);
    Route::post('/c_machine/update_mp', [MachineController::class, 'updateMp']);
    Route::match(['get', 'post', 'delete'], '/c_machine/delete_machine_use/{id}', [MachineController::class, 'destroyMachineUse']);
    Route::match(['get', 'post', 'delete'], '/c_machine/delete_total_mp/{id}', [MachineController::class, 'destroyTotalMp']);
    Route::match(['get', 'post', 'delete'], '/c_machine/delete/{table}/{where}/{id}', [MachineController::class, 'destroyAllowlisted'])
        ->middleware('admin.role:admin,kanit,kadiv,kasie,kadept,staff');
    Route::match(['get', 'post'], '/c_machine/cekData', [MachineController::class, 'cekData']);
    Route::get('/c_machine/get_autocomplete', [MachineController::class, 'autocomplete']);
    Route::match(['get', 'post'], '/c_machine/getTonaseMachine', [MachineController::class, 'tonaseMachine']);
    Route::post('/c_machine/getdatabomMesinDPR', [MachineController::class, 'bomMachines']);

    // Operations: Production Plan (C_production_plan)
    Route::match(['get', 'post'], '/c_production_plan', [ProductionPlanController::class, 'index']);
    Route::match(['get', 'post'], '/c_production_plan/production_plan', [ProductionPlanController::class, 'index']);
    Route::get('/c_production_plan/production_planAct/{table?}/{where?}/{id?}', [ProductionPlanController::class, 'form']);
    Route::middleware('admin.role:admin,ppic,qa,tm,kadiv,kasie,kadept,staff')->group(function (): void {
        Route::post('/c_production_plan/Add/{table}/{redirect}', [ProductionPlanController::class, 'add']);
        Route::post('/c_production_plan/Edit/{table}/{redirect}', [ProductionPlanController::class, 'edit']);
        Route::match(['get', 'post', 'delete'], '/c_production_plan/Delete/{redirect}/{table}/{where}/{id}', [ProductionPlanController::class, 'destroy']);
    });
    Route::post('/c_production_plan/import_excel', [ProductionPlanController::class, 'importExcel']);
    Route::post('/c_production_plan/import_excel_coba/{tanggal}', [ProductionPlanController::class, 'importExcelCoba']);
    Route::get('/c_production_plan/get_autocomplete', [ProductionPlanController::class, 'autocompleteProduct']);
    Route::get('/c_production_plan/get_autocompleteEdit', [ProductionPlanController::class, 'autocompleteProduct']);
    Route::get('/c_production_plan/get_autocompleteMesin', [ProductionPlanController::class, 'autocompleteMachine']);
    Route::get('/c_production_plan/get_autocompleteMesinEdit', [ProductionPlanController::class, 'autocompleteMachine']);
    Route::match(['get', 'post'], '/c_production_plan/getTonaseMachine', [ProductionPlanController::class, 'tonaseMachine']);

    // Operations: Material Transaction & Supply Reports (C_material_transaction)
    Route::match(['get', 'post'], '/c_material_transaction', [MaterialTransactionController::class, 'index']);
    Route::match(['get', 'post'], '/c_material_transaction/material_transaction', [MaterialTransactionController::class, 'index']);
    Route::match(['get', 'post'], '/c_material_transaction/material_transaction_coba', [MaterialTransactionController::class, 'daily']);
    Route::get('/c_material_transaction/material_transactionAct/{table?}/{where?}/{id?}', [MaterialTransactionController::class, 'form']);
    Route::get('/c_material_transaction/addition_supply_material', [MaterialTransactionController::class, 'addition']);
    Route::middleware('admin.role:admin,mixer,kadiv,kasie,kadept,staff')->group(function (): void {
        Route::post('/c_material_transaction/Add/{table}/{redirect}', [MaterialTransactionController::class, 'add']);
        Route::post('/c_material_transaction/Edit/{table}/{redirect}', [MaterialTransactionController::class, 'edit']);
        Route::match(['get', 'post', 'delete'], '/c_material_transaction/Delete/{redirect}/{table}/{where}/{id}', [MaterialTransactionController::class, 'destroy']);
    });
    Route::match(['get', 'post'], '/c_material_transaction/report_material_transaction_by_machine', [MaterialTransactionController::class, 'reportByMachine']);
    Route::match(['get', 'post'], '/c_material_transaction/report_material_transaction_by_part', [MaterialTransactionController::class, 'reportByPart']);
    Route::match(['get', 'post'], '/c_material_transaction/report_material_transaction_by_material', [MaterialTransactionController::class, 'reportByMaterial']);
    Route::get('/c_material_transaction/get_autocomplete_product', [MaterialTransactionController::class, 'autocompleteProduct']);
    Route::get('/c_material_transaction/get_autocomplete_material', [MaterialTransactionController::class, 'autocompleteMaterial']);
    Route::match(['get', 'post'], '/c_material_transaction/getTonaseMachine', [MaterialTransactionController::class, 'tonaseMachine']);

    // Operations: Runner (C_runner)
    Route::match(['get', 'post'], '/c_runner', [RunnerController::class, 'index']);
    Route::match(['get', 'post'], '/c_runner/runner', [RunnerController::class, 'index']);
    Route::match(['get', 'post'], '/c_runner/supply_material', [RunnerController::class, 'supplyMaterial']);
    Route::get('/c_runner/supply_materialAct/{table?}/{where?}/{id?}', [RunnerController::class, 'supplyMaterialForm']);
    Route::get('/c_runner/edit_runner/{tanggal}/{kode_product}/{no_mesin?}', [RunnerController::class, 'editRunner']);
    Route::post('/c_runner/update_runner', [RunnerController::class, 'updateRunner']);
    Route::middleware('admin.role:admin,kanit,kadiv,kasie,kadept,staff')->group(function (): void {
        Route::post('/c_runner/Edit/{table}/{redirect}', [RunnerController::class, 'edit']);
        Route::match(['get', 'post', 'delete'], '/c_runner/Delete/{redirect}/{table}/{where}/{id}', [RunnerController::class, 'destroy']);
    });

    // Operations: Inventory & Transaksi (C_inventory, C_transaksi)
    Route::match(['get', 'post'], '/c_inventory', [InventoryController::class, 'index']);
    Route::match(['get', 'post'], '/c_inventory/index', [InventoryController::class, 'index']);
    Route::get('/c_inventory/view_detail_prod/{id_product}', [InventoryController::class, 'viewDetailProd']);
    Route::match(['get', 'post'], '/c_inventory/total_prod_filter', [InventoryController::class, 'totalProdFilter']);
    Route::get('/c_inventory/view_analisis/{id_product}', [InventoryController::class, 'viewAnalisis']);
    Route::match(['get', 'post'], '/c_inventory/total_prod_analisis', [InventoryController::class, 'totalProdAnalisis']);

    Route::get('/c_transaksi/receiving', [TransaksiController::class, 'receiving']);
    Route::get('/c_transaksi/shipping', [TransaksiController::class, 'shipping']);
});
