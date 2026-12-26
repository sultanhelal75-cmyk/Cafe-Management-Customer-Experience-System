# Changelog

## 0.3.0 — 23 December 2026

Adds features 11–20 and integrates them with the original menu, pickup, counter, pricing and account workflows. The new migration preserves existing accounts and orders. No additional Composer packages are needed. See `UPGRADE.md` for setup.

## 0.2.0 — 10 December 2026

Extends the account foundation with connected features 1–10: branded QR menu, live availability, prices/VAT, counter orders, tracking, add-ons/notes, combos/pairings, happy hour, scheduled pickup and validated coupons.

### New

- Ten-table additive migration for menu, catalog relationships, promotions, orders and snapshots.
- Diagram-aligned models with Combo → MenuItem and Coupon/HappyHour → Promotion inheritance.
- Shared integer-money pricing and transactional order services, coupon row locking and repeat-submission protection.
- Public menu, item detail, QR and private tracking pages; customer pickup/history; staff board/builder/payment; admin catalog/add-on/promotion/branding pages.
- Item and combo availability checks at submission, authoritative quotes and historical charged values.
- Self-contained QR SVG generator; no new runtime dependency or external service.
- Test-only environment bootstrap to isolate the default suite from exported application database settings.
- Optional `cafe:demo` command that stops before overwriting an existing catalog.
- 62 additional tests, bringing the complete suite to 117 tests / 439 assertions.
- Updated setup, upgrade, feature map, MVC explanation, manual checks, dependency disclosure and latest code reference.

### Existing files updated

- `routes/web.php`: loads the new `routes/cafe.php`; original auth routes retained.
- Main layout, home and three role dashboards: navigation/actions for new workflows.
- `public/js/cafe.js`: preserves account helpers and adds builder, server quote and polling.
- `public/css/cafe.css`: menu/order/promotion styling matching the existing brand.
- `AppServiceProvider`: Bootstrap pagination for order lists.
- Documentation: replaces v0.1-only descriptions with this increment's behavior and limitations.

### Preserved

Original auth controllers, requests, middleware, User model, provisioning command, auth/profile views, four applied migrations and all original tests. `composer.json` and `composer.lock` have not changed. No existing users are recreated and no default privileged credentials are introduced. `CHANGED_FILES.md` lists exact added/modified paths compared with the original ZIP.

### Verification fixes included

MySQL testing found that the single DigitalMenu's explicit ID must be inserted deliberately even after test rollbacks advance AUTO_INCREMENT. Valid-combo testing found the inherited add-on pivot needed explicit foreign-key names. Both are fixed and covered by the passing suite. Final boundary checks also hide unpublished dessert suggestions, return 422 for overlong QR URLs and recheck customer cancellation state under the database lock.

## 0.1.0 — 11 November 2026

Initial Laravel MVC account foundation: registration, shared role login, verification, recovery, profile/password changes, role dashboards, trusted account provisioning and 55 automated tests.
