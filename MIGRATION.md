# MIGRATION.md - DPR CI3 to Laravel 13 (`PSI-343`)

Branch `laravel13`. CI3 PHP 8.3 port stays on `main` (commit `593f3fc`) as the
behavioral reference until owner-approved cutover.

## Locked Owner Decisions

| # | Topic | Approved Decision |
|---|---|---|
| 1 | URL canonicalization | Configurable `ASSET_URL` / `SESSION_PATH` (default root `ASSET_URL=""` for `dpr.padma.co.id`, subpath-compatible for `/dpr_staging`). Legacy `/index.php/<path>` prefixes stripped transparently by middleware. |
| 2 | `C_scheduler` (`tms` bridge) | Port behind `local.only` middleware + configurable `TMS_BASE_URL` (forced to `http://tms.invalid` in `phpunit.xml`, tested via `Http::fake` and fake WebSocket adapter; never contact LAN hardware IPs). |
| 3 | Dead/unlinked routes & clutter | Drop `C_label`, `C_report_global`, `C_operator::tes`, `C_report::debug_cutting_tool_data`, `Login_op::save_dpr`, `C_new::getDataDetail`, 9 unreferenced views, and ~66 root diagnostic/summary scripts. Keep `c_new/master_supply*` with clean redirect aliases from `c_new/master_turunan_material*` -> `c_new/master_supply*`. |
| 4 | CI3 defect fixes | Drop `FLUSH TABLES`; fix `M_import_csv` undefined `$id_bom` & `$ct_mc_aktual` ordering; remove stray `echo` in `productivity_by_part_by_machine_by_month` and `'a'` prefix on kanit `gross_prod`; strip `password`/`password_op` from unauthenticated `getDataDetail` (return `{divisi}` only); fix `master_mesinAct`, `getMax_bom`, and `getTonaseMachine`; drop hardcoded `dpr_injection_new.` schema prefixes. |
| 5 | Charting library | **Recharts** (MIT, native shadcn/ui styling) with export toolbar (SVG/PNG/CSV). |
| 6 | Excel export format | Genuine **`.xlsx`** via `phpoffice/phpspreadsheet` (and `.xls`/`.xlsx` reading via `IOFactory` for Production Plan import). |
| 7 | Zero production contact | Local MySQL `127.0.0.1:3306` isolated test DB `dpr_l13_test` only; zero contact with production/staging/LAN servers during development and tests. |

## Strict Allowlists

| Legacy Endpoint | Allowed `(table, pk_column)` | Constraints |
|---|---|---|
| `login_control/getDataDetail/{table}/{where}` | `('user', 'user_name')` | Public; returns ONLY `{divisi}` (never `password`). |
| `c_operator/getDataDetail/{table}/{where}` | Public: `('t_operator', 'nik')` -> `{divisi}` only. Authenticated: `planformachine.machno`, `t_bom.id_bom`, `t_product.id_product`, `t_product.kode_product`. | Never exposes `password_op`. |
| `c_machine/getPlanforMachineToday/{table}/{where}` | `('planformachine', 'machno')` | Admin auth required. |
| `c_new/Add`, `c_new/Edit`, `c_new/Delete` | `t_product` (`id_product`), `t_no_mesin` (`id_no_mesin`), `t_nama_mesin` (`id_nama_mesin`), `t_operator` (`id_operator`), `t_defectdanlosstime` (`id`), `user` (`id`), `year_day` (`id`), `target_produksi` (`id`), `ppm_target` (`id`), `f_cost_target` (`id`), `master_supply` (`id`) | Admin auth; allowlisted redirect targets; allowlisted writable columns per table; whitespace/control-char sanitizer preserved. |
| `c_machine/delete/{table}/{where}/{id}` | `machine_use` (`id_machine_use`), `total_mp` (`id_mp`) | Admin auth required. |
| `c_production_plan/{Add,Edit,Delete}` | `prod_plan_harian` (`id`) | Admin/PPIC/QA/TM auth. |
| `c_material_transaction/{Add,Edit,Delete}` | `material_transaction` (`id`) | Admin/Mixer auth. |
| `c_runner/{Edit,Delete}` | `material_transaction` (`id`) | Admin auth. |

## Route Map (CI3 -> Laravel 13)

- **Public & Auth**: `/`, `welcome`, `welcome/index`, `login_control`, `login_control/index`, `login_control/logout`, `login_control/getDataDetail/{table}/{where}`, `login_op`, `login_op/index`, `login_op/ceklogin`, `login_op/logout`.
- **Operator Portal & PWA**: `login_op/input`, `login_op/input_mesin`, `login_op/input_dpr`, `login_op/input_dpr_pwa`, `login_op/pwa_reference_data`, `login_op/pwa_session_ping`, `login_op/list_dpr`, `login_op/view_dpr_detail/{id_production}`, `login_op/change_password`, `login_op/change_passwordAct/{id?}`.
- **Operator AJAX & Sync**: `c_operator/getDataDetail/{table}/{where}`, `c_operator/get_autocomplete`, `c_operator/getdatabomMesinDPR`, `c_operator/getdataRelease`, `c_operator/showRelease/{id}`, `c_operator/showRelease_edit/{id}`, `c_operator/get_autocompleteDefect`, `c_operator/get_autocompleteLosstime`, `c_operator/check_prod_plan`, `c_operator/add`, `c_operator/hasil_input/{id_production}`, `api/Sync/submit`, `c_sync/queue_drain`, `c_sync/duplicate_review`, `c_sync/approve_duplicate/{id}`, `c_sync/reject_duplicate/{id}`.
- **Admin Dashboard & DPR**: `c_new/home`, `c_dpr/dpr`, `c_dpr/add_dpr`, `c_dpr/add`, `c_dpr/view_dpr/{id_production}`, `c_new/view_production_reporting_op/{id_production}`, `c_new/edit_production_reporting_op/{id_production}`, `c_new/edit_dpr_online`, `c_new/del_production_reporting_op/{id_production}`, `c_new/add_table_ng`, `c_new/add_table_lt`, `c_new/delete_detail_dl/{id_dl}/{id_production}/{type}`, `c_new/loadNG/{id_production}`, `c_new/loadLT/{id_production}`, `c_dpr/update_verif_kanit/{id}`, `c_dpr/verifikasi_dpr_by_kasi`, `c_dpr/edit_verif_bykasi`, `c_dpr/get_autocomplete_cutting_tools`, `c_dpr/print_ng_report`, `c_dpr/print_ng_monthly_report`.
- **Exports & CSV Import**: `c_export`, `c_export/index`, `c_export/view_month_data/{month?}/{year?}/{shift?}`, `c_import_csv`, `c_import_csv/index`, `c_import_csv/upload_csv`, `c_import_csv/process_import`, `c_import_csv/download_template`.
- **Reports (`C_dpr` & `C_report`)**: `c_dpr/report/{jenis}/{name}`, `c_dpr/productivity`, `c_dpr/productivity_detail`, `c_dpr/productivity_detail_by_part_by_month`, `c_dpr/view_detail_worst_nett/{kode}/{bulan}`, `c_dpr/view_detail_worst_gross/{kode}/{bulan}`, `c_dpr/view_detail_bypart/{kode}/{bulan}`, `c_report/productivity`, `c_report/productivity_quartal`, `c_report/annual_productivity`, `c_report/productivity_detail`, `c_report/productivity_detail_by_part_by_month`, `c_report/summary_prod_by_part`, `c_report/worst_gross_nett`, `c_report/productivity_by_month`, `c_report/productivity_by_part_by_machine_by_month`, `c_report/view_detail_worst_nett/{kode}/{bulan}`, `c_report/view_detail_worst_gross/{kode}/{bulan}`, `c_report/view_detail_bypart/{kode}/{bulan}`, `c_report/sevendata`, `c_report/productionPPM`, `c_report/production_qty_quartal`, `c_report/production_qty_ppm_detail`, `c_report/worst_defect_by_ppm`, `c_report/efesiencyMesin`, `c_report/defect`, `c_report/view_detail_ng/{kategori}/{bulan}`, `c_report/view_detail_ng_byproduct/{kode}/{tahun}/{bulan?}`, `c_report/view_detail_ng_bykategori/{nama}/{bulan}`, `c_report/losstime`, `c_report/view_detail_lt/{kategori}/{bulan}`, `c_report/view_detail_lt_byproduct/{kode}/{bulan}`, `c_report/view_detail_lt_bykategori/{nama}/{bulan}`, `c_report/view_detail_lt_byproduct_byname/{kode}/{nama}/{bulan}`, `c_report/target_create`, `c_report/target_update/{id}`, `c_report/target_delete/{id}`, `c_report/target_auto_copy`, `c_report/target_copy_next`, `c_report/target_month_status`, `c_report/analis`, `c_report/kanit_perform`, `c_report/detail_ng/{dari}/{sampai}/{kanit}`, `c_report/detail_lt/{dari}/{sampai}/{kanit}`, `c_report/report_akunting`, `c_report/report_qty_by_cust`, `c_report/report_qty_by_cust_yearly`, `c_report/reportCT`, `c_report/reportCTDetail`, `c_report/cutting_tool`, `c_report/report_daily_ok`, `c_report/report_product_monthly`, `c_report/report_product_monthly_export`.
- **Master Data (`C_new`)**: `master_product*`, `master_bom*`, `master_mesin*`, `master_namamesinAct*`, `master_op*`, `master_defect*`, `add_kategori_defect`, `delete_kategori_defect/{id}`, `get_kategori_defect`, `master_user*`, `master_work_days*`, `master_target_produksi*`, `master_target_ppm*`, `master_f_cost*`, `master_supply*` (+ redirects from `master_turunan_material*`), `cutting_tools`, `add_cutting_tool`, `edit_cutting_tool/{id}`, `update_cutting_tool`, `delete_cutting_tool/{id}`, `Add/{table}/{redirect}`, `Edit/{table}/{redirect}`, `Delete/{redirect}/{table}/{where}/{id}`.
- **Operations & Scheduler**: `c_machine/*`, `c_production_plan/*`, `c_material_transaction/*`, `c_runner/*`, `c_inventory/*`, `c_transaksi/{receiving,shipping}`, `c_scheduler/{ping,send_notif_controller_edit/{id},ping_ori}` (`local.only`).

## Pre-Declared TDD Seams

| Seam | What it catches | What it misses |
|---|---|---|
| Pure Sync & Batch helpers (`DprBatchBuilder`, `PwaReferenceNormalizer`, `SyncPayloadHelper`, `SyncDrainHelper`) | Payload validation, trimming, canonical JSON, row shapes, transient `qty_lt_minutes` stripping, duplicate gate verdicts, 5-group insert-plan ordering | SQL persistence, HTTP middleware, browser IndexedDB behavior |
| Pure Import & Export calculators (`IndonesianDecimalParser`, `DprExportMapper`, `NgConsistencyValidator`, `DprProductionCalculator`) | Indonesian/standard decimal parsing, 95-column (`A..CQ`, matching legacy `C_export.php`) sort/Calc DT/column mapping, reverse cavity ordering fix, NG reconciliation warnings | File upload multipart parsing, PhpSpreadsheet zip stream formatting |
| Allowlist Registry (`MasterAllowlist`) | Unauthorized tables, primary-key tampering, unallowlisted redirect targets, disallowed columns, whitespace sanitization | Route-level auth middleware |
| HTTP Feature Routes against `dpr_l13_test` (`DatabaseTransactions`) | Dual auth guards, lockouts, role scoping (`kanit` vs `admin`/`Kasie`), legacy `/index.php/` stripping, allowlist rejections, DPR CRUD/verif, PWA submit/drain/duplicate review, CSV/Excel import & `.xlsx`/CSV export, all reporting views/queries, TMS `local.only` + `Http::fake` | Visual CSS layout and live browser Service Worker caching |
| Frontend TypeScript + Vite build (`vp check`, `tsc --noEmit`, `npm run build`) | Type mismatches across Inertia props, React 19 / Recharts / PWA IndexedDB modules, subpath/root bundling | Runtime DOM event ordering on physical iOS Safari |

## Future Owner-Gated Staging & Cutover Runbook

1. Deploy `laravel13` to `/dpr_staging` (built with `ASSET_URL=/dpr_staging`),
   keeping Phase 1 CI3 `/dpr_tama` untouched.
2. Verify `php8.3` extensions (`xml`, `zip`, `gd`, `mbstring`), `.env` in
   `/var/www/shared/dpr_staging/`, and `verify.sh` + `authsmoke-dpr_staging.sh`.
3. Complete admin & operator UAT (including offline PWA capture + sync + drain).
4. After owner go-ahead, deploy root build (`ASSET_URL=""`) for `dpr.padma.co.id`
   and atomically swap `/var/www/html/dpr` symlink; enable `.252` `dpr:sync-drain`
   cron only at production cutover.
5. Rollback: flip `/var/www/html/dpr` symlink back to the preserved Phase 1 CI3
   release and reload `php8.3-fpm`.
