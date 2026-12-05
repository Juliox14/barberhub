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

## Disconnected service contract

`CustomerJoinIntent::issue($user, $barbershop)` issues an internally signed, purpose/user/shop/canonical-email-bound token with a 15-minute expiry. `CustomerJoinIntent::fromToken($token)` reconstructs a token but does not authorize it. `CustomerJoinService::join($intent)` resolves the authenticated guard user and rechecks persisted verification, current shop status and signature/bindings inside the transaction. No HTTP endpoint is registered. A future controller must issue/submit the intent only as part of an explicit, CSRF-protected incorporation action; loading a page, logging in or reserving must not call join.

The lock order is shop, authenticated user, then linked/candidate customer rows (candidate order by id). The shared shop row serializes service joins with guest resolution. Existing valid links are returned before searching other matching histories. New links reject multiple matches or a match owned by another account. Existing customer fields/relations are not copied from the global profile; linking changes user_id (and normal model timestamps) only. New rows use the persisted user identity.

The transaction permits up to three Laravel concurrency attempts. A violation of the named PostgreSQL shop/user unique constraint fails closed with `customer_link_conflict`; other query exceptions propagate. This is not a promise to recover every legacy-writer collision transparently.

## Phase 1 execution evidence

Writer test-first evidence: initial focused RED was missing CustomerJoinIntent; initial GREEN was 7 tests/32 assertions. Parent requested stronger rollback/collision/isolation coverage. The collision branch then had an observed PostgreSQL RED (native named-constraint QueryException, 1 test/19 assertions) before fail-closed handling was implemented.

Final writer self-checks:

- `php artisan test --compact tests/Feature/CustomerJoinServiceTest.php`: 9 passed, 45 assertions.
- First PostgreSQL invocation without DB_DATABASE override failed setup because phpunit supplied `:memory:` as the database. No live migration was run. Corrected command below passed.
- `DB_CONNECTION=pgsql DB_DATABASE=barberhub APP_URL=http://localhost php artisan test --compact tests/Feature/CustomerJoinConcurrencyTest.php`: 1 passed, 59 assertions, actual application migrations and synthetic extras in a random owned schema, cleanup asserted.
- Pint with the seven exact allowed PHP paths: passed. Unscoped dirty formatting was avoided because a human-owned untracked controller exists outside this feature.
- `php -l` on all seven feature PHP files: passed.

The PostgreSQL fixture uses actual application migrations and schema-local additions, not a full clone of the live database. It reproduces customer auditing and appointment tenant/time/status checks (including confirmed). Membership history, critical notifications and noncustomer audit triggers are intentionally omitted because the disconnected service does not write those tables. These omissions prevent claiming complete live-schema parity.

The reverse-order legacy guest-resolution probe demonstrates another unlinked customer can be created after joining. This remains an observed integration limitation, not a silently changed public behavior. Interleavings cover real invitation acceptance and guest resolution but not every public booking action. Do not equate the representative tests with future public-flow guarantees.

## Parent checks and remaining proof

- Parent PostgreSQL replay: 1 passed, 59 assertions, exit 0.
- Whole working-tree SQLite suite: 896 tests, 893 passed, 2 skipped, 1 failure, 7878 assertions, exit 1. The failure is `LandingPageTest::test_guests_can_view_landing_content_and_authentication_links`, expecting the previous landing copy in human-owned pre-existing edits.
- Causality probe in a baseline scratch copy: baseline LandingPageTest 2 passed/12 assertions (exit 0); overlaying only the pre-existing welcome/landing views reproduced the same failure (2 tests, 1 passed, 1 failed, 6 assertions, exit 1). No onboarding files were needed to reproduce it.
- The subsequent full scratch candidate suite also reported 893 passed/2 skipped/1 identical landing failure (exit 1). Restored welcome source hash matches the baseline, but the scratch compiled Blade cache still contains the overlaid landing. This attempt is NOT a clean full-suite pass; no additional repair/retry was attempted after the bounded setup corrections.
- Scratch setup failures were observed and retained: Composer symlink classmaps initially loaded parent application files; realpath-normalized classmap/PSR-4 rebinding fixed reflection checks. Git archive omitted ignored Laravel writable directories; creating those only in the temporary copy fixed the next setup error.
- Independent verifier: initial symlink-based focused passes were invalid for scratch-candidate isolation. Its permitted corrected setup stopped before probes with `ReflectionException: Class App\\Support\\CustomerJoinService does not exist`. Zero valid independent SQLite/PostgreSQL probes; no further automatic relaunch. A new explicitly authorized bounded verification is required before claiming independent approval.
- Read-only postcheck of public: still 38 applied migrations, 15 users, 14 customers/5 linked, 14 appointments, 31 appointment events and 5 invitations. The prepared unique constraint is absent from public; zero `customer_join_test_%` schemas remain. Counts are supporting evidence, not a cryptographic assertion that every live row is unchanged.

**Status:** implemented and self-tested, with PostgreSQL replay by the parent; independent verification incomplete. The human explicitly selected "Cerrar el informe con verificación pendiente" rather than authorizing another verifier attempt. No further attempt is authorized now. No public-flow activation or live migration. Do not report full phase-1 verification or proceed to phase 2 on these results.

## Proposed phase 2 (not authorized here)

First complete the independent phase-1 verification. Then implement purpose/operation-bound contextual account verification and transition existing unverified clients without synthetic verification or history loss. Plan auth redirects and a minimal existing-shop chooser, keeping staff/customer permissions separate and legacy membership data unchanged. Integrate explicit joining through the common service only alongside complete verification/context handling. Guest booking/invitations need their own writer/interleaving tests before removing implicit booking linkage; preserve session rotation and 2FA policies. Inactive-shop history read-only and privacy opt-out belong to the agreed corresponding phase, not this disconnected foundation.
