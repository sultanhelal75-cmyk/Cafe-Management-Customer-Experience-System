# Crema & Co. — Cafe Management and Customer Experience

Version **0.3.0** · 23 December 2026

This project extends the v0.2.0 Laravel application. It implements features **1–20** of the agreed list and retains registration, login, email verification, password recovery, profile editing, password changes, role dashboards and trusted admin/staff account creation.

**Already have a working setup?** Follow `docs/UPGRADE.md`. Back up MySQL, keep the same `.env` and `APP_KEY`, then run `php artisan migrate`.

## Implemented scope

| No. | Feature | Main workflow |
| --- | --- | --- |
| 1 | Branded QR Digital Menu | Public searchable/category-filtered menu, editable menu branding and downloadable menu QR SVG |
| 2 | Live Menu Availability | Staff/admin availability switches; open menu refreshes every 5 seconds; sold-out components disable their combo |
| 3 | Menu Pricing and VAT Management | Admin edits base prices and VAT; server calculates discounts, VAT and totals; orders preserve charged values |
| 4 | Counter Order Management | Staff/admin create walk-in/customer orders, edit pending unpaid orders and record payment/change |
| 5 | Order Status Tracking | Validated status transitions, staff status filter and private-link customer tracking with polling |
| 6 | Drink Customization and Add-ons | Per-line preparation notes, item-specific allowed add-ons and quantities |
| 7 | Combo and Dessert Pairing | Separately priced combos containing ordinary items; curated available dessert suggestions |
| 8 | Happy Hour Automation | Automatic best eligible percentage discount during an enabled start/end window |
| 9 | Pre-Order and Scheduled Pickup | Verified customers schedule pickup, view their orders and cancel pending unpaid orders |
| 10 | Coupon and Discount Validation | Case-normalized codes, time window, minimum spend, enabled flag, usage limit and atomic reservation |
| 11 | Loyalty stamp card | Earn stamps for paid, completed orders and apply a reward on a pending order |
| 12 | Digital receipt | View a paid order and print the receipt or save it as a PDF |
| 13 | Customer feedback | Rate a completed order once and optionally include a comment |
| 14 | Ingredient and supply inventory | Set units and low-stock thresholds, then inspect balances and movements |
| 15 | Automatic stock deduction | Completing an order deducts its saved recipe and add-on quantities once |
| 16 | Supplier and restocking management | Maintain contacts and record deliveries with date, quantity and unit cost |
| 17 | Waste and spoilage | Record a dated loss with a reason and update the balance |
| 18 | Sales and revenue analytics | Filter paid, completed sales by date and compare tender types and daily totals |
| 19 | Popular products and categories | Rank products and categories by units and net revenue |
| 20 | Daily closing | Compare counted cash against opening cash plus cash sales and lock the day |

## Using the new features

- **Admin** opens the dashboard to add inventory items, suppliers and recipes. Link each ingredient or supply to a regular product and enter the amount used per serving. A combo uses its components. Unlinked items do not deduct stock. To try the original demo menu with an empty stockroom, run `php artisan cafe:stock-demo` once. This optional command stops if inventory or suppliers already exist.
- **Staff and admin** open an inventory item to receive a delivery or log waste. Use the same unit for all quantities. Review feedback and close the drawer from the dashboard. Only close a day after finishing all payments. Closing blocks further payments on that Dhaka date.
- **Customers** open My orders to view receipts, submit feedback and use rewards. The amount paid including VAT must reach BDT 300 for one stamp. A fifth stamp unlocks a brownie with ice cream and a tenth unlocks a regular hot or cold drink. Select an eligible line before preparation or payment. A regular dessert with “brownie” in its name qualifies for the fifth reward. Staff include one scoop with that serving. Extra drink add-ons still cost money. Rewards do not stack with coupons or happy hour discounts.
- **Admin reports** use the payment date and include completed, paid orders. Net revenue is the pre-VAT subtotal less discounts. Cash reconciliation uses actual cash sales after change. Card and mobile sales are outside the drawer total.

## Stack and requirements

- PHP **8.2+** within Laravel 12's supported range; Composer 2.
- Laravel 12 with exact dependency versions in `composer.lock`.
- Blade, HTML, local Bootstrap **5.3.8**, CSS and basic JavaScript.
- MySQL; `.env.example` defaults to MySQL. Tests default to disposable in-memory SQLite.
- PHP extensions: `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `dom`, `xml`, `ctype`, `tokenizer`, `session` and Laravel's normal requirements. Tests also need `pdo_sqlite`.

There is no npm/Vite build. The browser uses same-origin fetch for live updates and server quotes. No new runtime package, payment gateway, external QR service or AI service was added. MVC and diagram mapping are explained in `docs/EXPLANATION.md`.

On a Mac using XAMPP, if `php` works outside VS Code but not inside its terminal, restart VS Code after updating your PATH, or use this in that terminal:

```bash
export PATH="/Applications/XAMPP/xamppfiles/bin:$PATH"
php -v
composer --version
```

Use the installed PHP path appropriate to your Mac; PHP must meet the version requirement.

## New installation only

Extract the ZIP, open the **crema-cafe** folder in VS Code and run:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Start MySQL. In phpMyAdmin's SQL tab or your MySQL client, create the database:

```sql
CREATE DATABASE crema_cafe
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

Set your actual database credentials in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=crema_cafe
DB_USERNAME=root
DB_PASSWORD=
APP_URL=http://127.0.0.1:8000
MAIL_MAILER=log
```

Use your own MySQL username/password. A blank password is only appropriate when that is how your local server is configured.

```bash
php artisan config:clear
php artisan migrate
php artisan serve
```

Open **http://127.0.0.1:8000**. Keep this terminal running. No queue worker or scheduled command is needed for these features.

## Accounts and local email links

Create admin/staff accounts in another terminal inside the project:

```bash
php artisan cafe:create-user --role=admin
php artisan cafe:create-user --role=staff
```

The command prompts for credentials; no preset passwords are supplied. Public registration always creates a customer. All roles use `/login` and require verified email to access cafe management or ordering.

With `MAIL_MAILER=log`, verification and reset messages go to **`storage/logs/laravel.log`**, not an inbox. Register or request a fresh reset, then find the newest `/email/verify/` or `/reset-password/` URL in the log. Open the complete URL with its query string. Verification must use the browser signed into that account. The **Forgot password?** link is on `/login`.

Use the same host and port as `APP_URL`. After changing `.env`, run `php artisan config:clear` and request a fresh link. If the log is empty, confirm the active mailer, trigger a new email action and inspect the latest error; simply opening the verification notice does not create another message. Real inbox delivery needs your provider's SMTP settings in `config/mail.php`/`.env`; SMTP delivery is not configured or claimed tested in this ZIP.

## Add sample data or create your menu

On an **empty catalog**, this optional command adds sample drinks, desserts, allowed add-ons, pairings and one combo:

```bash
php artisan cafe:demo
```

It stops if any item, add-on or promotion already exists. It preserves existing accounts. Prices and the sample **5% VAT are illustrative**; set the cafe's approved prices/rates yourself.

The sample coupon is `WELCOME10`: 10% off, BDT 300 minimum before VAT, 100 reserved uses, active for 30 days from seeding. The sample 15% happy hour is **disabled**; edit and enable an appropriate window in the admin screen to test it.

Log in as admin and open **Manage menu**, **Add-ons**, **Promotions** and **Menu branding** from the dashboard. Create ordinary items before creating combos; create add-ons before assigning them to drinks. A combo contains 2–8 distinct ordinary items, with its own price/VAT and no nested combos. Dessert pairing suggestions are curated, not an automated recommendation engine.

## Try the connected workflows

1. Visit `/menu` as a guest. Filter by category or name; open an item to view allowed add-ons and suggested desserts.
2. Register/verify a customer. Choose **Schedule a pickup**, add items and add-ons, enter a pickup 15 minutes to 7 days ahead and click **Calculate total**. Place the order and save its tracking link.
3. Sign in as staff/admin in a separate browser. Open `/counter/orders`, inspect the order and record cash/card/mobile payment received at the counter. For cash, the app calculates change.
4. Move the order through **Pending → Preparing → Ready → Completed**. The public tracking link refreshes within about 5 seconds. Completion requires payment.
5. Set a dessert unavailable at `/counter/availability`. Refreshing public menus show it sold out and disable any combo containing it. Submission always rechecks availability on the server.
6. Create a counter order from `/counter/orders/create`. You may edit it while pending and unpaid; editing explicitly uses current menu prices and promotion eligibility.

Card/mobile are records of payments already received; this app does not charge a card or contact a mobile-payment provider. Paid orders cannot be cancelled because refunds are outside this increment.

## QR menu on a phone

The QR encodes `APP_URL` followed by `/menu`. `127.0.0.1`/`localhost` on a phone refers to the phone, so configure an address the phone can reach.

For a local demonstration, use the Mac's Wi-Fi IP from System Settings, connect the phone to the same network and set, for example:

```dotenv
APP_URL=http://192.168.1.10:8000
```

```bash
php artisan config:clear
php artisan serve --host=0.0.0.0 --port=8000
```

Use your actual IP. Open `/menu/qr`, download the SVG and scan it. Use the new host consistently for login and email links as well. For deployment, use the site's public HTTPS URL. Keep the complete menu URL at most **106 UTF-8 bytes**; an overlong configuration produces HTTP 422. The brand text sits below the QR to preserve its scan area. Physical-device camera/network testing should be repeated on your own network.

## Business rules

- All displayed money is BDT. Menu and add-on prices exclude VAT.
- A line's add-on quantity is **per item**: two lattes with one extra shot each charge for two shots.
- Discounts apply to the pre-VAT subtotal, are allocated across lines in cents, then each line's configured VAT is rounded half-up. Add-ons use their parent item's VAT rate.
- At most one promotion applies. An entered valid coupon takes priority; otherwise the best eligible active happy hour is automatic. An invalid entered coupon returns an error instead of silently substituting a happy hour.
- Happy hour uses one dated window, start inclusive/end exclusive, **Asia/Dhaka** time. Create separate windows for other days; recurring scheduling is outside this design. Eligibility is evaluated when the order is submitted, not at future pickup time.
- A quote is an estimate and does not reserve a coupon. Order submission rechecks price/availability/eligibility and reserves a use in a database transaction. Cancelling an unpaid order releases it. Unpaid reservations do not automatically expire; staff must cancel abandoned orders.
- Saved orders retain names, prices, add-on charges, VAT and discount snapshots when the catalog changes. Editing a pending unpaid order intentionally recalculates them.
- An order accepts up to 30 lines, 1–50 units per line, and up to 10 permitted add-on choices with 1–5 units each. Maximum subtotal is BDT 1,000,000.
- Staff control live menu availability. Stock is deducted at completion using the recipe saved when the order was placed or edited. A shortage prevents completion until the missing stock is replenished.

## Permissions

| Action | Guest | Verified customer | Verified staff | Verified admin |
| --- | --- | --- | --- | --- |
| View menu/QR | Yes | Yes | Yes | Yes |
| View tracking with secret link | Yes | Yes | Yes | Yes |
| Create/view own scheduled pickup | No | Yes | No customer screen | No customer screen |
| Cancel own pending unpaid pickup | No | Yes | Via counter | Via counter |
| Counter orders/status/payment | No | No | Yes | Yes |
| Toggle item availability | No | No | Yes | Yes |
| Edit menu/prices/VAT/add-ons/promotions/branding | No | No | No | Yes |
| View receipt | Paid walk-in tracking link | Own paid orders | Yes | Yes |
| View stamp card and submit feedback | No | Own account | No | No |
| Apply reward | No | Own orders | Linked customer | Linked customer |
| Read reviews, receive deliveries, record waste and close day | No | No | Yes | Yes |
| Edit inventory definitions, suppliers or recipes and run reports | No | No | No | Yes |

Profile, password and logout remain available before verification so an account can correct its email. Tracking links are bearer links: anyone who has one can view that order's items and totals, so share them only with the intended recipient. They omit customer contact details and internal IDs.

## Tests and documentation

```bash
php artisan config:clear
php artisan test
```

The supplied test configuration uses **in-memory SQLite** and test mail/sessions. It requires `pdo_sqlite`. Do not point `RefreshDatabase` tests at the real cafe database. See `docs/TEST_REPORT.md` for the completed MySQL, SQLite, browser, migration and concurrency checks.

- `docs/UPGRADE.md`: preserve existing installation and accounts.
- `docs/FEATURES_1_TO_10.md`: feature acceptance criteria and implementation map.
- `docs/EXPLANATION.md`: MVC, class relationships and calculation explanation.
- `docs/CHANGELOG.md` and `docs/CHANGED_FILES.md`: changed files and retained authentication.
- `docs/MANUAL_TESTS.md`: repeatable checks on your machine.
- `docs/CODE_REFERENCE.md`: latest custom source code in one searchable document.
- `docs/DEPENDENCIES.md`: packages and references.
- `docs/AI_USE_DRAFT.md`: honest disclosure to complete after your team's review.

The supplied outline also requires meaningful student implementation/understanding, an approved 20-feature scope, real GitHub contributions and sprint evidence. This project and its assistant-run tests do not satisfy those student evidence requirements by themselves. Review, modify and understand the code and record only work your team actually performs.
