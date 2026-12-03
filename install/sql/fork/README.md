# Fork Database Migrations (`install/sql/fork/`)

All database schema changes and index additions specific to this fork MUST be placed in this directory — **never** in `install/sql/incremental/upd_XXXX.sql`.

## Why?
Upstream ISPConfig tracks incremental SQL patches strictly sequentially via `server.dbversion` (`upd_0001.sql` ... `upd_0108.sql`). Adding a fork migration as `upd_0109.sql` would collide with future upstream releases and corrupt `server.dbversion`.

## Naming Convention
- SQL files: `0001_short_description.sql`, `0002_next_change.sql`, ...
- Optional PHP hooks: `install/patches/fork/0001_short_description.php` defining class `fork_0001_short_description` with `onBeforeSQL()` and/or `onAfterSQL()`.

## Tracking
Applied migrations and their SHA-256 checksums are recorded in the `sys_fork_migrations` table and executed automatically on both fresh installations (`configure_database()`) and updates (`updateDbAndIni()`).
