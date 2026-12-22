# Offline-First PWA IndexedDB Schema and Async Sync Queue

**Status**: accepted

Shop-floor operators use iOS Safari and Android phones on factory Wi-Fi where
the Background Sync API is unavailable and requests can drop mid-shift. The
React PWA preserves the exact `dpr_pwa` v1 IndexedDB database and stores
(`pending_records` keyed by `id_production`, `reference_data`, `session`) plus
the `POST api/Sync/submit` fast-accept contract so any in-flight records stored
on devices survive cutover from CI3 to Laravel 13 without data loss.

`api/Sync/submit` authenticates either `admin` or `operator` sessions, validates
the JSON shape, and performs an idempotent insert into `t_sync_queue`
(`UNIQUE KEY uk_id_production`) without touching production tables. Asynchronous
draining (`c_sync/queue_drain` behind `local.only` middleware and
`php artisan dpr:sync-drain`) atomically claims rows (`pending -> processing`),
checks `id_production` existence and the `(tanggal, mesin, shift, id_bom)`
duplicate gate, and either inserts transactionally via the shared insert-plan
seam or flags `duplicate_review` for supervisor approval/rejection.
