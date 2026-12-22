# Strict Allowlist Gateways, Legacy URL Parity, and Modern Reporting Stack

**Status**: accepted

All active CI3 URL paths (including legacy `/index.php/...` prefixes and
redirect aliases from `c_new/master_turunan_material*` to `c_new/master_supply*`)
are preserved 1:1 so bookmarks, operator habits, and external scripts keep
working across root (`dpr.padma.co.id`, `ASSET_URL=""`) and subpath
(`/dpr_staging`) deployments. However, legacy generic URI-segment endpoints
(`Add`, `Edit`, `Delete`, `getDataDetail`, `getPlanforMachineToday`) are locked
down behind explicit PHP allowlists for tables, key columns, writable columns,
and redirect targets, with 100% bound SQL parameters and credential fields
stripped from all lookup responses.

`c_scheduler/*` is ported behind `local.only` middleware with configurable
`TMS_BASE_URL` and injectable HTTP/WebSocket adapters (forced to
`http://tms.invalid` in tests) so hardware integrations are testable without
touching LAN IPs. Reporting replaces legacy vendored PHPExcel `.xls` and
Highcharts with genuine `.xlsx` via `phpoffice/phpspreadsheet` and MIT-licensed
Recharts charts with export toolbars.
