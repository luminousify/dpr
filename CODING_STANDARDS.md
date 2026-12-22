# CODING_STANDARDS.md - dpr

Read at review time. Mechanical checks (`php -l`, Pint formatting, PHPStan
level 7, `vp check`, `tsc --noEmit`, layer boundaries, no Unicode em-dashes in
source/tests, and no hardcoded LAN/production IPs in code/tests) are enforced
by `scripts/pre-commit`. This file covers judgement calls and repo-specific
contracts.

## Judgement-call style rules

- Use domain terms from `GLOSSARY.md` consistently in class names, methods,
  routes, tests, and UI copy; avoid the synonyms listed under `_Avoid_`.
- Design deep modules: hide non-trivial domain logic behind small, stable
  service/repository interfaces rather than pass-through wrappers.
- Keep controllers thin: validate inputs via FormRequest or explicit
  validation, delegate work to a service, and return an Inertia response,
  JSON payload, streamed download, or redirect.
- Prefer early returns over deep nesting, extract named constants for domain
  codes and limits (such as the 104-column DPR export layout, shift bounds,
  and allowlisted master tables), and keep diffs surgical.
- Reuse shared UI primitives (`AppSidebarLayout`, `DataTable`, `ReportChart`,
  `AsyncCombobox`) instead of duplicating table/chart/form boilerplate across
  pages.

## Repository and SQL contracts

- Every SQL query uses bound parameters (`?` or Query Builder bindings) with
  zero string interpolation of user input.
- Every legacy generic endpoint (`c_new/Add`, `c_new/Edit`, `c_new/Delete`,
  `c_machine/delete`, `c_production_plan/{Add,Edit,Delete}`,
  `c_material_transaction/{Add,Edit,Delete}`, `c_runner/{Edit,Delete}`,
  `login_control/getDataDetail`, `c_operator/getDataDetail`,
  `c_machine/getPlanforMachineToday`) validates target tables, key columns,
  redirect targets, and writable columns against explicit PHP enums /
  allowlist registries.
- Never qualify tables with hardcoded schema prefixes (`dpr_injection_new.`).
  Use the active Laravel database connection so `dpr_l13_test` and future
  staging/prod databases work identically.
- Never execute `FLUSH TABLES` or DDL statements from application code.
- Never return credential fields (`password`, `password_op`) from any lookup
  endpoint, Inertia prop, or PWA identity payload.

## Generated identifiers, imports, and hardware bridges

- Generated identifiers (`id_production`, `lot_global`) and normalized sync
  payloads must be asserted against explicit format contracts and worked
  examples, not tautological recomputations.
- CSV decimal parsing must handle Indonesian (`1.440,5`, `1.440`) and standard
  (`1440.5`, `1440`) formats deterministically via a pure parser module.
- Excel exports emit genuine `.xlsx` via `PhpOffice\PhpSpreadsheet`; Excel
  imports read both `.xls` and `.xlsx` via `PhpSpreadsheet\IOFactory`.
- Outbound TMS / machine controller calls (`c_scheduler/*`) must go through
  injected HTTP/WebSocket adapters gated by `local.only` middleware and
  `config('dpr.tms_base_url')`, never raw `curl_*` or hardcoded IPs.
- Tests must keep `Http::preventStrayRequests()` active and never contact any
  non-loopback host.
