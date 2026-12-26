# Verification report for v0.3.0

The coding assistant ran these checks on 23 December 2026 in isolated test environments. Students should repeat the workflows locally for their own sprint evidence.

## Automated checks

PHP 8.4.23, Laravel 12.72.0 and PHPUnit 11.5.57 ran the complete suite on each engine.

| Database | Tests passed | Assertions | Failures |
| --- | ---: | ---: | ---: |
| In-memory SQLite | 134 | 621 | 0 |
| Disposable MySQL 8.4.13 | 134 | 621 | 0 |

The suite keeps the account and first ten feature checks. It replaces the old test for absent routes with a login requirement check. New tests cover loyalty thresholds, one-time rewards, paid add-ons, cancellations, receipt access, feedback ownership, recipe arithmetic, immutable order snapshots, insufficient stock, delivery and waste history, reporting and cash reconciliation.

Blade caching, route caching and Laravel Pint checks on the changed PHP files passed.

## Upgrade and integration

- Created a paid order and a pending order using the original v0.2.0 project. Ran the new migration on that MySQL database. The roles, password hash, menu, order number and total survived. A receipt and category were added for the old sale. No old completed order deducted stock or earned stamps again.
- Loaded sample stock, then completed the pending combo. This posted four stock movements and awarded one stamp. Coffee beans fell from 1,000 g to 982 g.
- Ran two PHP processes against MySQL for each duplicate payment, completion and closing. In each pair, one request succeeded and one was rejected. The order had one receipt, one set of stock deductions and one new stamp. The day closed once with zero cash difference.
- In Chromium 138, checked the customer screens at 390 px and admin pages at 390 and 1,320 px. Generated a PDF from the paid receipt, submitted feedback, confirmed the admin could read it, received stock, recorded waste and closed the drawer.

The test runs used local sample data. Safari, a physical printer, live SMTP and a production deployment were outside these checks. Default PHPUnit settings use in-memory SQLite. Never run a database-resetting test suite on your cafe database.

---

# Historical checks for v0.2.0

Executed by the coding assistant on 10 December 2026. These are observed results from the supplied source, not a claim that the students ran them or that production deployment has been certified.

## Automated suite

| Environment | Result |
| --- | --- |
| PHP 8.4.23, Laravel 12.72.0, PHPUnit 11.5.57, in-memory SQLite | **PASS — 117 tests, 439 assertions** |
| Same PHP/app/test suite with real MySQL 8.4.13, dedicated disposable schema | **PASS — 117 tests, 439 assertions** |
| Original account tests | All 55 retained unchanged and passing within both full runs |
| Added cafe tests | 62 additional cases, including parameterized access checks |
| PHP formatting on new/modified PHP modules | Laravel Pint applied; checked again after formatting |
| Composer manifest/lock | `composer validate --strict --no-check-publish` passed |
| Blade templates | `php artisan view:cache` compiled successfully |
| JavaScript syntax | `node --check public/js/cafe.js` passed; Node used only as a verification tool |

The suite covers normal/invalid/boundary input, guest/customer/staff/admin access, record ownership, live-menu output, published/sold-out catalog checks, combo validation, allowed add-ons, money rounding, VAT, discount allocation, price snapshots, duplicate submissions, pending edits/rollback, payment/change, status restrictions, coupon limits/windows, pickup time bounds, demo non-overwrite and retained authentication behavior. There is no claim of exhaustive path/branch coverage.

Default reproduction after `composer install`:

```bash
php artisan config:clear
php artisan test
```

`phpunit.xml` uses test-only keys, in-memory SQLite, array mail/cache/sessions and reduced hashing cost. It does not use the cafe's MySQL data. `tests/bootstrap.php` also aligns PHP server variables with the forced test environment, preventing pre-existing shell database settings from bypassing the test configuration; the SQLite suite was rerun with conflicting exported MySQL settings to verify this. `pdo_sqlite` is needed.

For MySQL testing, create a **separate disposable test database**, copy `phpunit.xml` to a local test configuration and override `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` with `force="true"` for that configuration. Then run `php vendor/bin/phpunit -c <your-test-config>`. RefreshDatabase can drop tables: never use the real cafe database. The environment-specific test configuration and credentials used by the assistant are not in this ZIP.

## Upgrade and concurrent integration checks on MySQL

| Check | Observed result |
| --- | --- |
| Apply the four original migrations, create an existing account, then apply the new migration | Existing user's ID and password hash unchanged; new order tables present |
| Two independent PHP processes submit different items with the same coupon limited to one use | One order created, one rejected; database has exactly one new order and `times_used=1` |

The concurrency check used distinct products to ensure the coupon row, rather than a shared product row, controlled the contested quota.

## Real browser checks

Executed using Playwright with Chrome Headless Shell against the PHP server, real HTML forms/CSRF/session cookies and a disposable SQLite database. **No JavaScript page errors observed.**

- Registered a customer and opened the actual verification link emitted to the development mail log.
- Submitted two lattes with one extra shot per latte and WELCOME10; server total **BDT 585.90**.
- Recorded BDT 600 cash and verified **BDT 14.10** change.
- Changed staff status and observed customer tracking update automatically through Preparing and Ready, with Paid status.
- Marked Brownie unavailable and observed both Brownie and its combo become Sold out in another open menu through polling.
- Created a counter order and edited a pending Americano order to quantity two; server total **BDT 378.00**.
- Checked 1440px desktop and 390px mobile layouts, mobile navigation and absence of horizontal overflow.

Screenshots were inspected internally and are not shipped with accounts, tokens or payment data. Final small boundary changes were verified by the full 117-test suite after this browser run.

## Independent QR checks

A separate test-only ZXing-C++ decoder recovered the exact input from rendered QR matrices for 29-, 36-, **106-** and 40-byte URLs, including a query string and UTF-8 text. Unit/feature tests additionally verify symbol shape, SVG response, brand escaping and rejection above 106 bytes. Actual phone camera and local network reachability remain checks to repeat on the user's equipment.

## Limits

No external SMTP, payment gateway, physical printer/camera, refund, load/stress or internet production deployment test is claimed. MySQL 8.4 was exercised; MariaDB and every allowed PHP version were not separately exercised. Happy hour is a dated window, pickup has no capacity scheduling, unpaid coupon reservations need explicit cancellation, and inventory/stock modules remain outside this increment. Use `MANUAL_TESTS.md` to record your own results.
