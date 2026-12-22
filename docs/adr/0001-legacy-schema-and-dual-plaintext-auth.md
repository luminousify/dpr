# Legacy Schema Compatibility and Dual Plaintext Authentication

**Status**: accepted

The Laravel 13 rewrite operates directly against the existing `dpr_injection_new`
MySQL database (27 core tables, `t_sync_queue`, and 67 reporting views) with
zero schema changes and no Laravel migrations. Sessions, cache, and queues use
`file`/`array`/`sync` drivers so no framework tables are created, and the MySQL
connection uses `utf8`, non-strict `sql_mode` (omitting `ONLY_FULL_GROUP_BY`
and `STRICT_TRANS_TABLES` to match legacy reporting views and queries), and
stringified PDO fetches.

Authentication uses two independent Laravel session guards (`admin` over `user`
and `operator` over `t_operator` with `status = 1`) preserving plaintext
password comparison so existing user/operator records remain readable by the
Phase 1 CI3 release during parallel staging and instant rollback. Both guards
add session regeneration on login, session invalidation on logout, and login
rate limiting (`5 attempts / 300s`). Password hashing migration is deferred
until after owner-approved production cutover.
