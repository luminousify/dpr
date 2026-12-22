# CODING_STANDARDS.md - dpr

Read at review time. Mechanical checks (`php -l`, Pint, PHPStan level 7,
`vp check`, `tsc --noEmit`, layer boundaries, no Unicode em-dashes, no banned
LAN/production IPs, no `dpr_injection_new.` prefix, no `FLUSH TABLES`, no raw
`curl_*`, no bare `Route::redirect()`, empty `database/migrations/`, non-DB
session/cache/queue drivers, and `PDO::ATTR_STRINGIFY_FETCHES => true`) are
enforced by `scripts/pre-commit` and `tests/Feature/GuardrailsTest.php`. This
file covers judgement calls and repo-specific contracts.

## Judgement-call style rules

- Use domain terms from `GLOSSARY.md` consistently in class names, methods,
  routes, tests, and UI copy; avoid the synonyms listed under `_Avoid_`.
- Design deep modules: hide non-trivial domain logic behind small, stable
  service/repository interfaces rather than pass-through wrappers.
- Keep controllers thin: validate inputs via FormRequest or explicit
  validation, delegate work to a service, and return an Inertia response,
  JSON payload, streamed download, or redirect.
- Prefer early returns over deep nesting, extract named constants for domain
  codes and limits (such as the 95-column `A..CQ` DPR export layout, shift
  bounds, and allowlisted tables), and keep diffs surgical.
- Reuse shared UI primitives (`AppSidebarLayout`, `OperatorLayout`,
  `DataTable`, `ReportChart`) instead of duplicating table/chart/layout
  boilerplate across pages.
- Verify PHP-to-TypeScript payload and unit symmetry end-to-end: normalizer
  and controller field names (for example `PwaReferenceNormalizer` `id_pr` /
  `cavity_product`) and physical units (Loss Time in hours vs minutes) must
  match the exact keys and units consumed by React/PWA forms.
- Keep redirects subpath-safe (`/dpr_staging` compatible) via
  `redirect()->to(url(...))` and frontend `appUrl(...)`, and enforce explicit
  `posisi` role middleware (`admin.role:...`) on role-scoped mutations.

## Repository, allowlist, and credential contracts

- Every SQL query uses bound parameters (`?` or Query Builder bindings) with
  zero string interpolation of user input.
- Every legacy generic endpoint (`c_new/{Add,Edit,Delete}`,
  `c_machine/delete`, `c_production_plan/{Add,Edit,Delete}`,
  `c_material_transaction/{Add,Edit,Delete}`, `c_runner/{Edit,Delete}`,
  `login_control/getDataDetail`, `c_operator/getDataDetail`,
  `c_machine/getPlanforMachineToday`) validates target tables, key columns,
  redirect targets, and writable columns against explicit allowlist registries
  (`MasterAllowlist`, `OperationsAllowlist`, `DprBatchBuilder`) and aborts
  with `404`/`403` on unallowlisted inputs rather than falling back silently.
- Select explicit non-credential columns (or strip `password` / `password_op`)
  on every query touching `user` or `t_operator` outside `AuthRepository`, and
  preserve existing credentials when a blank password is submitted on edit.

## Generated identifiers, imports, and hardware bridges

- Assert generated identifiers (`id_production`, `lot_global`) and normalized
  sync payloads against explicit format contracts and worked examples, not
  tautological recomputations.
- Parse Indonesian (`1.440,5`, `1.440`) and standard (`1440.5`, `1440`) CSV
  decimals deterministically via `IndonesianDecimalParser`.
- Emit genuine `.xlsx` via `PhpOffice\PhpSpreadsheet`; read both `.xls` and
  `.xlsx` via `PhpSpreadsheet\IOFactory`.
- Route outbound TMS / machine controller calls (`c_scheduler/*`) through
  injected HTTP/WebSocket adapters gated by `local.only` middleware and
  `config('dpr.tms_base_url')` / `config('dpr.tms_timeout_seconds')`, keeping
  `Http::preventStrayRequests()` active across all tests.
