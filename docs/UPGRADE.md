# Upgrade v0.1.0 to v0.2.0 without losing accounts

This ZIP contains a complete source tree. The four original migrations and all existing authentication controllers, requests, middleware and User model are retained. One new migration adds the menu/order tables; it does not recreate `users`.

1. Stop the development server. Back up your current project and export its MySQL database using phpMyAdmin or your usual MySQL backup method.
2. Extract the new ZIP. Copy its `crema-cafe` source files into your existing project, allowing source files to update. **Keep your existing `.env`, `APP_KEY`, database and any personal files.** The ZIP has `.env.example` only. If you keep the new extracted folder instead, copy your old `.env` into that folder before proceeding.
3. Open a terminal in the updated `crema-cafe` folder and run:

```bash
composer install
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan migrate
php artisan serve
```

Do **not** run `cp .env.example .env`, `php artisan key:generate`, `composer run setup` or `migrate:fresh` for an existing installation. Those are not upgrade commands. Keeping the same key preserves encrypted sessions. `migrate:fresh` deletes your data.

4. Log in using an existing account. Your role, password hash, phone, profile and verification status are preserved. Open the dashboard's new feature links.
5. If your catalog is empty, optionally run `php artisan cafe:demo` in another terminal. Otherwise enter your menu using the admin pages.

## What the migration adds

`2026_12_10_000001_create_menu_and_order_tables.php` creates `digital_menus`, `menu_items`, `combo_menu_item`, `add_ons`, `add_on_menu_item`, `menu_item_pairings`, `promotions`, `orders`, `order_items` and `order_add_ons`.

It links `orders.customer_id` and `orders.created_by` to the existing `users.id`. Walk-in orders have a nullable customer. Money columns use DECIMAL; line and add-on snapshots preserve order history.

If a migration reports an error, keep your backup and inspect the error before retrying. MySQL DDL is not fully transactional; do not reset the whole database to fix a partially applied migration. The tested normal upgrade successfully preserved an existing user's ID and password hash.

## Paths after the upgrade

| Who | Path |
| --- | --- |
| Everyone | `/menu`, `/menu/qr` |
| Admin | `/admin/menu`, `/admin/menu/settings`, `/admin/addons`, `/admin/promotions` |
| Staff/admin | `/counter/orders`, `/counter/orders/create`, `/counter/availability` |
| Customer | `/preorders/create`, `/my/orders` |
| Tracking-link holder | `/track/<secret-token>` |

Email verification is still required for authenticated cafe features. Use the original admin/staff command if you have not created those roles yet. No shared credentials were added.
