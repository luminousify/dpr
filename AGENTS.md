# AGENTS.md - dpr

Laravel 13 application (PHP 8.3, React 19, Inertia 3, Tailwind 4, shadcn/ui)
implementing Daily Production Report (DPR) injection molding operations,
offline-first PWA recording, reporting, Excel/CSV export & import, and machine
monitoring over the legacy `dpr_injection_new` schema (`PSI-343`).

## Navigation pointers

- Domain vocabulary: `GLOSSARY.md` (use canonical domain terms everywhere in
  code, tests, PRs, and tickets).
- Architectural decisions: `docs/adr/` (`0001-legacy-schema-and-dual-plaintext-auth.md`,
  `0002-offline-pwa-indexeddb-and-async-sync-queue.md`,
  `0003-strict-allowlist-gateways-and-legacy-url-parity.md`).
- Review-time standards: `CODING_STANDARDS.md`.
- Migration contract, route map, allowlists, and TDD seams: `MIGRATION.md`.
- Legacy schema source of truth: `tests/Fixtures/schema.sql` (27 tables,
  `t_sync_queue`, 67 MySQL views). Consult before writing SQL; key legacy
  gotchas: `t_production_op_dl` PK is uppercase `id_DL`, `select_bom` aliases
  `t_bom.id_product` as `id_p_pr`, and `t_production_op` has no `ct_quo` or
  `cal_dt` columns.
- Local binaries when not on `PATH`:
  - PHP 8.3: `C:/laragon/bin/php/php-8.3.36-Win32-vs16-x64/php.exe`
  - Local MySQL 8.0.46: `127.0.0.1:3306` (`root`, empty password; do not start
    or stop `mysqld.exe`).

## Agent skills

When running engineering skills in this repository, consult:

- `docs/agents/issue-tracker.md` (Plane workspace `padma`, project `PSI`)
- `docs/agents/triage-labels.md` (canonical five triage labels)
- `docs/agents/domain.md` (glossary and ADR consumption rules)

## Quality gate

Run the full local CI check before committing or handing off:

```bash
composer ci:check
npm run build
```

`composer ci:check` runs `npm run check` (`vp check`), `npm run types:check`
(`tsc --noEmit`), `pint --parallel --test`, `phpstan analyse` (level 7), and
`php artisan test`.

## Guardrails and standing rules

- **Zero production contact**: Never connect to, query, dump from, curl, or
  test against `192.168.1.202`, `192.168.1.201`, `192.168.1.200`,
  `192.168.1.252`, `192.168.1.56`, `192.168.1.40`, `192.168.1.57`, or any
  `*.padma.co.id` / `*_tama` / `*_staging` host from local dev or test runs.
- **Isolated test database**: PHPUnit runs strictly against local MySQL
  `127.0.0.1:3306` database `dpr_l13_test` (`phpunit.xml` enforces
  `force="true"` and `tests/TestCase.php` aborts immediately if host is not
  loopback or database does not end with `_l13_test`). Treat local
  `dpr_injection_new` as strictly read-only.
- **No Laravel migrations against legacy DBs**: Keep `database/migrations/`
  empty. Store local test DDL strictly under `tests/Fixtures/schema.sql`. Use
  `file`/`array`/`sync` drivers for sessions, cache, and queues.
- **Layer boundaries** (mechanically enforced by `scripts/pre-commit`):
  - `app/Http/Controllers/`: thin request validation, service call, response.
  - `app/Services/`: domain logic and orchestration; zero `DB::` calls.
  - `app/Repositories/`: parameterized query builder / bound SQL only; zero
    `App\Services` imports; explicit allowlists for any dynamic target.
- **TMS hardware bridge (`c_scheduler/*`)**: Strictly behind `local.only`
  middleware and configurable `TMS_BASE_URL` (forced to `http://tms.invalid`
  in `phpunit.xml` and covered via `Http::fake` / fake transport).
- **Pre-commit hook**: `scripts/pre-commit` (installed in the repo git hooks
  directory). Guarded by `[ -f "$TOP/artisan" ]` so legacy CI3 branches are
  unaffected.
