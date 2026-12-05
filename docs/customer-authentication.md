# Customer authentication and onboarding

Status: implementation in progress on `feat/customer-join-integrity`. Do not treat this document as a successful final verification record until the final results section is populated.

Barvel keeps one global `User`, staff-only `Membership` relationships and independent tenant `Customer` histories. Logging in and booking never constitute permission to join a shop. Joining is an explicit action and requires verified ownership of the account email.

## Entry points and identity rules

- `/barbershops/{slug}/login`: existing global-account login in that shop's context.
- `/barbershops/{slug}/register`: account creation and real email-code verification; no customer link is created at either step.
- `/barbershops/{slug}/join`: explicit authenticated confirmation, using a server-issued intent, before linking a verified account.
- `/barbershops/{slug}/verify-email`: verification transition for a pending contextual operation or an existing unverified linked client.
- Invitation links preserve their shop and expected email through login/registration, then require explicit acceptance. A different submitted email must not silently turn an invitation into ordinary signup.
- `/register` is an explanation/compatibility entry point, not a global signup form; generic signup POST is disabled.

Staff continue to use their existing login and membership-based panels. Customer-only accounts use their own shop destination or minimal selector, never staff access inferred from a legacy role. Context is operation-scoped rather than a shared session `current_shop`, so two tabs do not overwrite each other's tenant intent.

## Development migrations — apply later, not during implementation

The implementation does not migrate the existing development or production database. Back up development first and inspect pending migrations before applying these two additive changes:

```sh
php artisan migrate:status
php artisan migrate --path=database/migrations/2026_11_01_000000_add_normalized_email_uniqueness_to_users.php --no-interaction
php artisan migrate --path=database/migrations/2026_12_05_081122_add_customer_user_uniqueness.php --no-interaction
```

These instructions are for the configured development connection only, not production. Review the target environment before running them. Do not use `migrate:fresh`, `db:wipe` or automatic data repair.

- The normalized account-email index fails safely if existing canonical collisions are present; it does not rewrite or merge users. Resolve any collision through a separate authorized process.
- The customer constraint permits multiple guest rows with null `user_id`; it rejects multiple linked rows for the same shop/user. Do not confuse duplicate customer-email groups with duplicate shop/user links.
- Existing PostgreSQL audit/monitoring objects are not installed by these migrations. See [PostgreSQL provenance](../odd/reports/customer-join-postgresql.md) before planning production deployment.
- Configure a working development mail transport and queue processing as required by the existing environment so real email-code/reset messages can be received. Do not disable verification to compensate for missing mail delivery.

## Browser acceptance checklist

Use synthetic accounts and two shops; do not test against production records.

1. Guest booking remains available without creating an account or client linkage.
2. Guest navigation offers login and joining the current shop; authenticated unlinked users see joining; linked users see their profile.
3. Register in shop A and verify by code; no customer link exists yet. Explicitly confirm joining and recover an unambiguous existing customer history without overwriting contact fields.
4. Wrong, expired, reused and rate-limited codes do not verify an account or expose history.
5. Ordinary login into shop B does not join it; explicit confirmation joins only B using existing credentials.
6. Two tabs for A and B preserve their own authentication/join context, including reset and verification.
7. Password reset, 2FA and device-transfer confirmation retain the correct shop without weakening existing protections.
8. New/existing-account invitations converge on explicit verified joining; wrong-account, expired and already-used invitations fail or resolve safely.
9. Ambiguous customer-email matches stop joining without creating another row, merging or reassigning histories.
10. General login keeps staff destinations; customer-only accounts get one-shop access or a minimal selector of their own shops, never a marketplace.
11. Existing unverified clients can complete verification without losing their links; client access does not confer staff permissions.
12. Inactive-shop own history is read-only; booking/joining/writes are blocked while privacy opt-out remains available.
13. Mobile/PWA navigation and returning sessions preserve the same state rules; sensitive pages must not be served from a shared/offline cache.

## Final results

Pending completion, integration, focused regressions, isolated PostgreSQL runs and the single final independent verification. Known pre-existing dirty landing-copy test failures must be reported separately, never silently rewritten or excluded from reported totals.
