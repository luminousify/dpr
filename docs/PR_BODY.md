## Summary

Phase 2 rewrite of **DPR** (`PSI-343`) from CodeIgniter 3 (`main` @ `593f3fc`) to **Laravel 13 + PHP 8.3 + React 19 + Inertia 3 + Tailwind 4 + shadcn/ui + Recharts** over the legacy `dpr_injection_new` schema (zero DDL migrations).

```text
app/
├── Console/Commands/DrainSyncQueueCommand.php  # php artisan dpr:sync-drain
├── Http/
│   ├── Controllers/
│   │   ├── Auth/        # dual plaintext auth (admin + operator guards, 5/300s throttle)
│   │   ├── Dpr/         # DPR CRUD, inline Defect (NG)/Loss Time (LT), Verifikasi Kanit/Kasie
│   │   ├── Export/      # 95-column (A..CQ) genuine .xlsx + UTF-8 BOM CSV
│   │   ├── Import/      # CSV preview, Indonesian decimal & NG reconciliation import
│   │   ├── Master/      # allowlisted Master CRUD + master_turunan_material* -> master_supply*
│   │   ├── Operations/  # Machine, Screen Monitoring, Production Plan Harian, Supply Material, Runner, Inventory, TMS bridge
│   │   ├── Operator/    # Operator portal, DPR input, autocompletes, receipt
│   │   ├── Reports/     # C_dpr::report (incl. Total Dispose, OT), C_report analytics, Target Loss Time CRUD/copy, Product Monthly .xlsx
│   │   └── Sync/        # Antrean Sinkronisasi submit/drain & Tinjauan Duplikat
│   └── Middleware/      # StripIndexPhpPrefix (root + subpath), EnsureAnyAuthenticated, EnsureAdminRole, EnsureLocalOnly
├── Repositories/        # 100% bound SQL / Query Builder; explicit non-credential column selection
└── Services/            # pure calculators, allowlist registries, PhpSpreadsheet export/import, TMS adapter
resources/js/
├── pwa/                 # dpr_pwa v1 IndexedDB, session ping, reference cache, backoff sync engine, DPR calculator
├── components/          # DataTable, ReportChart (Recharts + SVG/PNG/CSV export), OperatorDprForm
└── pages/               # Auth, Dashboard, Master, Operator/PWA, DPR, Export, Import CSV, Reports, Operations
```

```mermaid
sequenceDiagram
    participant Op as Operator PWA (IndexedDB dpr_pwa v1)
    participant API as POST /api/Sync/submit
    participant Q as Antrean Sinkronisasi (t_sync_queue)
    participant Drain as dpr:sync-drain / c_sync/queue_drain (local.only)
    participant DB as t_production_op + Release + NG/LT + Cutting Tool
    Op->>API: enqueue DPR payload (idempotent by id_production)
    API->>Q: insert pending (HTTP 200 queued)
    Drain->>Q: atomic claim pending batch
    alt duplicate (tanggal + mesin + shift + id_bom) unconfirmed
        Drain->>Q: mark duplicate_review (Tinjauan Duplikat for Kanit / Kasie)
    else new or confirmed duplicate
        Drain->>DB: transactional 5-group insert via DprBatchBuilder allowlist
        Drain->>Q: mark done
    end
```

Key legacy CI3 defects fixed in this rewrite:
- Stripped `password` / `password_op` from unauthenticated `getDataDetail` (`{divisi}` only) and all Master / Operator / DPR Inertia props; blocked mass assignment of `cek_kanit` / `cek_kasi` / `pic_kasi` in `DprBatchBuilder`.
- Fixed `M_import_csv` undefined `$id_bom` (Release rows now populate) and `$ct_mc_aktual` ordering before reverse Cavity calculation; fixed `master_mesinAct`, `getMax_bom`, and `getTonaseMachine` (`$portdata` bug); removed stray `echo`, stray `'a'` prefix on Gross Production, `FLUSH TABLES`, and hardcoded `dpr_injection_new.` schema prefixes.
- Dropped dead CI3 routes (`C_label`, `C_report_global`, `C_operator::tes`, `C_report::debug_cutting_tool_data`, `Login_op::save_dpr`, `C_new::getDataDetail`), 9 unreferenced views, and ~66 root diagnostic scripts; added subpath-safe redirects `c_new/master_turunan_material*` -> `c_new/master_supply*`.
- Placed `c_scheduler/*` TMS hardware bridge behind `local.only` middleware, configurable `TMS_BASE_URL`, and injectable `WebSocketTransportInterface`.

## Evidence

- **Before (`main` @ `593f3fc`):**
  CodeIgniter 3 monolith with interpolated SQL, unguarded generic `Add`/`Edit`/`Delete` table gateways, `password`/`password_op` exposure on unauthenticated `getDataDetail`, broken `M_import_csv` reverse Cavity and Release insertion, `PHPExcel` `.xls` exports, Highcharts, and no automated feature/static-analysis gate.
- **After (`laravel13`):**
  - `composer ci:check` exited `0`:
    - `vp check`: 81 files formatted, 0 warnings / 0 errors across 77 JS/TS files
    - `tsc --noEmit`: 0 errors
    - `pint --parallel --test`: passed
    - `phpstan analyse` (level 7): 0 errors across 102 PHP files
    - `php artisan test`: **88 passed (1,872 assertions)** against isolated local `127.0.0.1:3306` / `dpr_l13_test` (`TestCase::assertIsolatedLocalTestDatabase()` + `Http::preventStrayRequests()` + `TMS_BASE_URL=http://tms.invalid`)
  - Vite builds passed for both subpath (`ASSET_URL=/dpr_staging npm run build`) and root (`npm run build`).
  - Live local browser QA on `127.0.0.1:18043` passed with **0 console errors and 0 network errors** across Admin Login + Divisi auto-detect, Dashboard, DPR, Tinjauan Duplikat, Export, Import CSV, Machine, Production Plan Harian, Inventory, and Operator PWA + `pwa_session_ping`.
  - Zero production/staging/LAN contact during development, tests, and browser QA; local `dpr_injection_new` remained read-only.

## Merge Danger

**Door:** Two-way

Branch `laravel13` leaves legacy CI3 `main` (`593f3fc`) untouched, keeps `database/migrations/` empty (zero schema changes), and supports parallel staging under `/dpr_staging` while Phase 1 CI3 `/dpr_tama` stays live. Production cutover of `dpr.padma.co.id` is an atomic symlink swap with instant rollback to the preserved CI3 release.

**Blast Radius:** High (at production cutover) / Low (branch merge & `/dpr_staging` deploy)

- Cutover replaces all shop-floor DPR recording, offline PWA sync, Kanit/Kasie verification, Excel/CSV export & import, reporting, and TMS machine controller notifications.
- Requires staging `.env` configuration (`ASSET_URL=/dpr_staging`, `SESSION_PATH=/dpr_staging`, `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`), PHP 8.3 extensions (`pdo_mysql`, `xml`, `zip`, `gd`, `mbstring`), iOS Safari offline PWA UAT, and enabling `php artisan dpr:sync-drain` cron + production `TMS_BASE_URL` / WebSocket transport binding only at owner-approved cutover.
