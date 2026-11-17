# H8 staff provisioning and scope migration

Staff provisioning requires explicit identity, password, supported role and
matching scope configuration. Supply passwords through secure environment
settings; there are no reusable password defaults. Never put passwords, hashes,
tokens or real account details in logs, issues or command output.

`config/seed_admins.php` declares the staff accounts and environment variable
names. Each entry requires username, name, email and password. Choose one role:

- `national`: no school, district or province scope values.
- `school`: one uniquely matching school name; no district or province values.
- `district`: an existing district ID; no school or province values.
- `provincial`: an existing province ID; no school or district values.

All configured entries are validated before any account is created. Missing or
invalid scope, including duplicate school names under the database collation,
rejects the whole batch. A unique school match uses the canonical database name.
Both staff seeder entry points preserve existing accounts' passwords, profiles,
roles and permissions; provisioning is not an account-update or rotation tool.

## Migration ownership and rollback

Run actual schema migrations with schema changes, provisioning and reference-data
writes quiesced, through the normal backup and deployment review process.

The scope migration records its added columns durably in
`migration_h8_user_scope_columns` before DDL, since MySQL DDL commits implicitly.
Retain this ownership table through the migration's lifetime and in backups.
Rollback removes migration-owned columns and their data, then the ownership
table; it preserves pre-existing columns and their data across separate processes.

For an older application of this migration without ownership evidence, rollback
deliberately retains all scope columns. Reconcile any resulting schema manually
through the normal review process; never infer ownership from current column
existence or delete the ownership table as ordinary cache data.

## Operational limits

Production exposed-password rotation is a separate operational requirement and
remains unverified without trustworthy evidence. Source removal, a reset command
or isolated tests do not prove rotation of real accounts. Never attempt exposed
credentials to check whether they still work.

Duplicate-name refusal protects provisioning; it does not replace stable school
identity in authorization. Existing same-name school accounts and later reference
data changes still require the separate C5 correction (#241). Concurrent DDL,
production legacy-data mapping and exhaustive logging-failure behavior are not
certified by the isolated validation.
