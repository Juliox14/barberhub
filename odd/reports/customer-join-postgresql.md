# PostgreSQL provenance and customer-join integrity

Phase 1 keeps the live database unchanged. The development schema contains additional PostgreSQL protections that a migration-only installation does not reproduce. Treat these objects as observed environment dependencies, not as an approved production installation mechanism.

## Evidence and provenance

The baseline is Git commit `633d38c`. The inspected development server is PostgreSQL 16.15. Phase 0 reconciled 38 applied migrations with 38 repository migration files. Phase 1 confirmed 38 tracked migration files before adding its own migration.

Read-only searches of the current tree found no definitions for the objects below. The following searches of locally available Git history also returned no matches:

```sh
git log --all --oneline -G 'barberhub_(audit|validate|sanitize|record|current)|membership_role_history|chk_.*_demo|CREATE TRIGGER' -- . ':!package-lock.json'
git log --all --oneline --diff-filter=A -- '*.sql' '*.psql' '*.pgsql'
```

Existing rebranding documentation (`docs/rebranding-barvelio.md`, `odd/tasks/rebrand-barvelio.md`) describes the development PostgreSQL Docker volume and a previous Compose location; this identifies an environment, not the author or installation procedure of these objects. No files outside the authorized project were inspected. No remote Git history was fetched.

**Conclusion:** the origin, author and installation date remain unproven. An external/manual installation is a hypothesis, not an established fact. PostgreSQL catalogs do not provide a reliable function/trigger creation timestamp. Absence from available Git history does not prove absence from every historical or external resource.

## Observed additional objects

| Objects | Purpose from catalog definitions | Application dependency and security relevance |
| --- | --- | --- |
| `audit_logs`, `barberhub_audit_trigger()` | AFTER INSERT/UPDATE/DELETE snapshots on customers, appointments, memberships, barbershops, barbers, services and business hours | Not referenced by application code, but a live trigger write depends on the table and helpers. Useful additional audit, not authorization. |
| `barberhub_sanitize_jsonb(jsonb)` | Redacts selected top-level credential keys before snapshots | Audit helper; does not anonymize names, email addresses or arbitrary nested sensitive data. |
| `barberhub_current_app_user_id()` | Reads optional `barberhub.app_user_id` setting and returns a numeric identifier or null | Attribution helper. Actor attribution must not be assumed when application code does not set the connection-local value. |
| `critical_events`, `barberhub_record_critical_event(...)` | Persists critical events and calls `pg_notify('barberhub_critical_events', ...)` | Supplemental event delivery. No application listener dependency established; NOTIFY is not a durable consumer queue. Payload privacy must be assessed before production adoption. |
| `barberhub_barbershop_critical_trigger()` | Emits an event for transition to inactive/suspended shop status | Supplemental monitoring, not an access guard. |
| `barberhub_membership_critical_trigger()` | Emits role changes and privileged membership deletions | Supplemental monitoring, not authorization. |
| `membership_role_history`, `barberhub_membership_history_trigger()` | Retains previous/new membership role and status | Supplemental provenance; distinct from `security_audit_logs`. |
| `barberhub_validate_appointment_tenant()` | BEFORE INSERT/UPDATE rejects barber, service or customer from a different tenant, SQLSTATE 23514 | Defense in depth relevant to history isolation. This database-only guard is absent from migration-only SQLite tests. |
| `chk_appointments_status_demo` | Restricts appointment status to scheduled, confirmed, completed, cancelled or no_show | Domain-integrity defense; must be checked against application vocabulary before adoption. |
| `chk_appointments_time_window_demo` | Requires ends_at > starts_at | Domain-integrity defense. |
| `chk_memberships_role_demo` | Allows owner/admin/barber/staff/customer | Broader than recognized application staff roles. Must NOT be treated as an authorization allowlist. |
| `chk_memberships_status_demo` | Allows active/invited/inactive/suspended | Domain-integrity constraint, not customer suspension functionality. |

The customer audit trigger returns NEW (or OLD after DELETE); its inspected body does not rewrite historical customer fields. It can still cause the original write to fail if its dependent objects are missing or invalid.

## Isolated PostgreSQL validation

The existing pattern is `tests/Feature/GuestBookingConcurrencyTest.php`: random test-owned schema, explicit connection/search_path, schema assertion before migrations and in forked children, independent PDO connections, statement deadlines, and cleanup in finally. Never run migration commands against the default development/public schema.

For this phase, the relevant protections are the customer audit path and appointment tenant/time/status validation. The isolated fixture must qualify/rebind every reference to its own schema: copying a body containing `public.customers` or `public.audit_logs` unchanged is unsafe. Use only synthetic records. Test both successful writes and rollback of audit/history effects. Membership monitoring/NOTIFY is outside the disconnected join writer's behavior; document any omitted objects rather than claiming full live-schema parity.

No new dependency is required: the environment has `pdo_pgsql`, `pcntl` and `posix` extensions. The test suite defaults to SQLite, so PostgreSQL concurrency evidence must name an explicit PostgreSQL run, not a skipped SQLite test.

## Future reproducible deployment (proposal only)

1. Assign ownership and decide which extra objects are supported product schema versus development-only monitoring.
2. Capture reviewed definitions, dependencies, table constraints/indexes, grants and function execution/search-path properties into versioned installation artifacts. Current catalog inspection is not a complete production schema backup.
3. Keep privacy/retention and actor attribution decisions explicit; do not adopt snapshot/NOTIFY logging blindly.
4. Reconcile supported role/status values with application behavior. Preserve the legacy customer membership until separately authorized.
5. Exercise empty-install and upgrade paths on disposable PostgreSQL, including tenant rejection, transactional auditing, cleanup and restore/recovery expectations.
6. Test a deployment using only versioned assets. A green `migrate` against this existing development volume is not reproducibility evidence.

No production migrations for these objects, live changes, grants, listeners or deployment changes are authorized in phase 1.

## Global identity email uniqueness (proposal only)

`users.email` is currently unique on the raw varchar value. A case/whitespace-normalized lookup alone does not prevent two concurrent registrations from inserting different representations of the same identity.

A future change should pair one canonical normalization policy across all account writers with a database-enforced canonical unique key (for PostgreSQL, for example a reviewed expression index on `lower(btrim(email))`, or a canonical column with a unique constraint). Audit Unicode/collation behavior and all owner/barber/customer registration and email-change paths first. Preflight collisions, preserve original display data as appropriate, and test concurrent registration and email change on PostgreSQL.

Phase 1 does not change `users` constraints or account registration behavior. Its customer-email normalization must not be presented as solving global identity uniqueness. No provider-specific dot/plus rewriting is permitted.

## Known transition limitations

- The new service is not connected to booking or invitations in this phase. Existing public booking can still implicitly link verified accounts; this is unchanged behavior, not a verified new invariant.
- Existing invitation writers do not acquire the new service's complete lock/ambiguity policy. A unique shop/user key prevents two linked rows for one account, but does not alone guarantee email ambiguity rules under every legacy-writer interleaving.
- Multiple unlinked rows per email remain valid stored data and can block a new join. Existing valid links are returned without claiming additional histories.
- Existing unverified links, the legacy `customer` membership and historical fields remain untouched. The verification transition belongs to phase 2.

## Phase 1 execution evidence

Pending implementation and independent verification. Record actual commands, successes, failures and skipped checks here before closure; do not infer concurrency guarantees from SQLite.
