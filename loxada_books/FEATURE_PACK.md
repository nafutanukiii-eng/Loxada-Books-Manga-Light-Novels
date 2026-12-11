# Loxada Books — Phase 1 Feature Pack

## Scope and compatibility

This release targets PHP 8.1+ and MySQL on XAMPP only. It does not change the existing visual system or move the project to Supabase/Vercel. The upgrade is additive: `sql/migrations/2026_12_feature_pack.sql` creates new tables and backfills the initial order event without deleting existing data. `installer.php` applies the migration on existing and fresh databases. Fresh-install definitions are mirrored at the end of `sql/schema.sql`.

Back up the database before upgrading. Reload `index.php` after starting Apache and MySQL. The installer will apply the migration automatically.

## Audit and implementation plan

The project uses a single `index.php` router, a shared `config.php`/PDO connection, `shop_lib.php` for cart and order logic, `shop_views.php` for storefront/order views, and SQL migrations applied by `installer.php`. Existing author, digital entitlement, inventory, and BI rules remain in place.

Files changed or added:

- `config.php` — database-backed per-request user role/status refresh; local mail/environment defaults; environment-overridable DB connection for isolated tests.
- `installer.php` — registers the feature migration for both existing and new databases.
- `features_lib.php` — reusable follow/progress, order authorization/events, reviews, notifications, mail-log, and login-lock helpers.
- `index.php` — feature actions and routes, follow/review/progress/comments, user administration, notifications, password reset, invoice, Library additions, Continue reading and Popular this week.
- `shop_lib.php` — order event hooks and idempotent paid transition so analytics/entitlements are written once.
- `shop_views.php` — order details/invoice links and order event timeline.
- `assets/site.css` — appended print/timeline helper rules only; existing rules are untouched.
- `sql/migrations/2026_12_feature_pack.sql` and `sql/schema.sql` — additive table definitions.
- `README_XAMPP.md`, `AUTHOR_AND_DIGITAL_CONTENT.md`, `FEATURE_PACK.md`, `tests/checkout_flow.php` — setup, behavior and testing documentation.

## Tables added

`series_follows`, `reading_progress`, `order_events`, `reviews`, `password_resets`, `notifications`, `chapter_comments`, `login_attempts`, `series_views`, and `user_reader_preferences`.

## Feature status and manual checklist

1. **Author approval/session refresh — implemented.** Sign in as a customer, apply as author, approve from admin, then load Creator Studio in the applicant's existing browser session. Confirm no logout is needed. Suspend the user from admin management and confirm the next request logs them out.
2. **Cart/checkout — code hardened; automated test supplied, not executed in this build environment.** Run `php tests/checkout_flow.php` with XAMPP CLI. Test physical, digital, mixed cart, quantity change, remove, stock limit, COD rejection for digital, missing shipping fields, selected-line-only cart clearing, stock decrement/restore, manual payment, library entitlement, duplicate confirmation and refresh.
3. **Follow/bookmark and progress — partially implemented.** Follow/unfollow on series page; progress saves by CSRF-protected POST only for readable chapters; home Continue reading; Library Following and free published chapter discovery. Card-level follow state is not added.
4. **Order details/receipt — implemented.** Owner/admin authorization, order event history, printable invoice, links from orders list. Confirm placed/payment/status/cancel events and print output in browser.
5. **Ratings/reviews — partially implemented.** Series-level review eligibility, edit-one-review behavior, average/count and admin hide. Product-card aggregate ratings and product detail review presentation remain to be completed.
6. **Admin user management — implemented.** Search and pagination, role change, suspend/reactivate, self-change guard, last-active-admin guard, audit log, unlock action. Verify with at least two admin accounts before production use.
7. **Forgot password — partially implemented.** Single-use SHA-256 token, 60-minute expiry, neutral response, email/IP request caps, local mail log and local-only reset URL. SMTP transport is an adapter hook and is not bundled; verify file permissions and reset workflow on XAMPP.
8. **Refunds/returns — not implemented in this pack.** Existing refunds table is preserved. A complete refund workflow still needs partial refund accounting, BI net returns, stock return movement, and digital entitlement revocation.
9. **Notifications — partially implemented.** Notification table/page, mark-read/mark-all, author decision, payment confirmation, order status and new chapter notifications. Refund-decision notification depends on the refund workflow.
10. **Chapter comments/Popular this week — partially implemented.** Read-entitlement checks, length cap, per-minute posting cap, owner delete/admin hide; daily view counter and popularity row currently rank by view count with recent-series fallback. Read/sales/follow signals are not yet blended into the score.
11. **Login protection — partially implemented.** Failed attempts recorded and temporary lockout applies across email/IP; admin unlock and audit lockout record. Validate threshold/lock timer under concurrent real XAMPP requests before production.
12. **Reader modes — not implemented beyond progress persistence.** Existing long-scroll behavior and access checks remain unchanged. Single-page mode, RTL, page jump, keyboard navigation, preload, and preference UI remain follow-up work; preference table is reserved.

## Checkout test log

| Check | Expected | Result in this environment |
|---|---|---|
| PHP syntax lint | All PHP files parse | PASS — all project PHP files linted successfully |
| Throwaway MySQL checkout suite | End-to-end database flows pass | NOT RUN — this runtime has no PDO drivers (`PDO::getAvailableDrivers()` is empty) and no MySQL client/server |
| Browser/XAMPP flow | Real browser checkout and print flows | NOT RUN — XAMPP is not available in this runtime |

Do not interpret the unavailable database test as a passing checkout test. Run the supplied suite on the local XAMPP installation and retain its console output.

## Later Supabase/Vercel port notes

- Replace MySQL-specific `AUTO_INCREMENT`, `ENGINE=InnoDB`, `INSERT IGNORE`, `ON DUPLICATE KEY`, `DATE_SUB`, `DATE_ADD`, `IF`, `CONCAT`, `CURRENT_DATE`, `NOW`, and `FOR UPDATE` patterns with PostgreSQL equivalents. Business helpers isolate several upsert/time expressions; existing application SQL still needs a systematic port.
- Replace local `storage/mail.log` with a managed email provider/SMTP service and secure secret storage.
- Move `uploads/`, `private_downloads/`, and chapter page images to private object storage with signed/authorized delivery; preserve `page.php` and `download.php` entitlement checks.
- Move PHP sessions to a shared session store or managed auth; role refresh must query authoritative user state.
- Move login/comment/password-reset throttles to a shared atomic rate-limit store to work across serverless instances.
- Schedule cleanup of expired password reset/login attempt rows and retention of audit/notification data.
- Use database transactions/RPCs for stock reservation, paid-order idempotency, BI facts, refunds, and digital entitlements.
- Revalidate all authorization and IDOR protections at the API boundary; do not rely on client-side visibility.

## Phase 2 additions in this delivery

- Product detail pages now show verified-purchase ratings/reviews, average score and review count. Product reviews use the existing purchase eligibility check and admin hide action.
- Manga reader now offers long-scroll and single-page modes, page jump, previous/next page controls, and LTR/RTL direction. Signed-in users can save reader mode and direction in `user_reader_preferences`.
- Author approval no longer requires a logout/login cycle: `user()` refreshes role and account status from MySQL on each request, so the next request after approval sees the new author role. Suspended accounts are invalidated on the next request.

## Important remaining deployment work

- Refunds/returns are not included in this release. The legacy `refunds` table is present, but there is no safe partial-refund workflow, entitlement revocation, stock-return accounting, or net-sales BI treatment yet. Do not manually mark refunds completed until those accounting rules are implemented.
- Password reset uses a neutral response, hashed single-use token, 60-minute expiry and request throttles. The default `MAIL_DRIVER=log` writes reset URLs to `storage/mail.log` for local XAMPP testing. Real customer email requires configuring a working SMTP transport; the project intentionally does not claim that email delivery works out of the box.
- Notifications, chapter comments, Popular this week, login lockout, follows/progress, invoices and user management are included as described above, but require browser testing on the target XAMPP/MySQL version.
