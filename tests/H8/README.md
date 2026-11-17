# H8 provisioning and scope migration regression

Use an isolated checkout and locked dependencies. Never point these tests at an
application database. Production password rotation is a separate operational
requirement: these fixtures and the reset command are not rotation evidence.

## Provisioning

```sh
php vendor/bin/phpunit -c tests/H8/phpunit.xml
```

This suite uses `tests/bootstrap.php`, an empty environment directory, isolated
configuration/storage/public paths, in-memory SQLite, fake disks/mail and blocked
stray HTTP. It never loads the checkout's `.env` or resets existing data. It tests
all supported roles, intended and denied attachment access, complete-batch
rejection for invalid or ambiguous scope, database-canonical school names,
password hashing, preservation through both seeder entry points, credential-safe
successful command output and SQLite rollback. All identities are fictional;
assertions never print passwords or stored hashes.

## MySQL / MariaDB: separate-process migration matrix

Create a new disposable database in an isolated database container with no host
ports and an internal-only network. Set `H8_MYSQL_TEST=1`, `H8_MYSQL_HOST`,
`H8_MYSQL_DATABASE` (must start with `h8_review_`), `H8_MYSQL_USERNAME`, and
`H8_MYSQL_PASSWORD`; optional `H8_MYSQL_PORT` defaults to 3306. Supply the random
test database password privately through an environment file, not command output.
PHP requires PDO MySQL and permission to start child PHP processes.

```sh
php vendor/bin/phpunit --no-configuration \
  --bootstrap tests/H8/mysql-bootstrap.php tests/H8/ScopeMigrationMySQLTest.php
```

The bootstrap uses Illuminate Database directly; it never boots Laravel or reads
application configuration, environment, mail or storage. This suite **drops and
recreates users and migration_h8_user_scope_columns in the opted-in database**.
It covers all 16 subsets of pre-existing role/scope columns (fresh, full and every
partial schema), fictional permission rows, repeated up() after a process restart,
and down() in another process. Snapshots compare complete `SHOW CREATE TABLE users`
and rows before/after. A missing ownership record preserves all columns/data.

The migration records only its added columns in a durable database table before
DDL, since MySQL DDL commits implicitly. Retain that table through the migration's
lifetime and backups. Rollback removes owned columns and their data, then the
ownership table; it never removes pre-existing columns. For an older application
of this migration without ownership evidence, down() deliberately retains all
scope columns. Reconcile any resulting schema manually through the normal review
process; never infer ownership from current column existence.

Run actual schema migrations only with schema changes and provisioning/reference
writes quiesced. Tests do not certify concurrent DDL or production legacy data.
Duplicate-name refusal is a provisioning safeguard, not stable-ID authorization:
existing same-name school accounts/reference-data changes still need the separate
C5 fix (#241). Successful-output coverage is not exhaustive logging fault testing.
