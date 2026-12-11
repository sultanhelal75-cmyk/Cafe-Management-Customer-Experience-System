# Exact source changes from v0.1.0

Computed by byte comparison with the original authentication ZIP. No original file was removed. Runtime/cache/private files are excluded.

**52 added files; 18 modified files; 83 original files byte-identical.**

## Modified files

- `README.md`
- `app/Providers/AppServiceProvider.php`
- `docs/AI_USE_DRAFT.md`
- `docs/CHANGELOG.md`
- `docs/CODE_REFERENCE.md`
- `docs/DEPENDENCIES.md`
- `docs/EXPLANATION.md`
- `docs/MANUAL_TESTS.md`
- `docs/TEST_REPORT.md`
- `phpunit.xml`
- `public/css/cafe.css`
- `public/js/cafe.js`
- `resources/views/dashboards/admin.blade.php`
- `resources/views/dashboards/customer.blade.php`
- `resources/views/dashboards/staff.blade.php`
- `resources/views/home.blade.php`
- `resources/views/layouts/app.blade.php`
- `routes/web.php`

## Added files

- `app/Console/Commands/SeedCafeDemo.php`
- `app/Http/Controllers/Admin/AddOnController.php`
- `app/Http/Controllers/Admin/MenuItemController.php`
- `app/Http/Controllers/Admin/PromotionController.php`
- `app/Http/Controllers/MenuController.php`
- `app/Http/Controllers/OrderController.php`
- `app/Http/Requests/MenuItemRequest.php`
- `app/Http/Requests/OrderRequest.php`
- `app/Http/Requests/PromotionRequest.php`
- `app/Models/AddOn.php`
- `app/Models/Combo.php`
- `app/Models/Coupon.php`
- `app/Models/DigitalMenu.php`
- `app/Models/HappyHour.php`
- `app/Models/MenuItem.php`
- `app/Models/Order.php`
- `app/Models/OrderAddOn.php`
- `app/Models/OrderItem.php`
- `app/Models/Promotion.php`
- `app/Services/OrderService.php`
- `app/Services/PricingService.php`
- `app/Services/QrCode.php`
- `app/Support/Money.php`
- `config/cafe.php`
- `database/migrations/2026_12_10_000001_create_menu_and_order_tables.php`
- `docs/FEATURES_1_TO_10.md`
- `docs/UPGRADE.md`
- `docs/class_diagram_model.json`
- `resources/views/admin/addons/index.blade.php`
- `resources/views/admin/menu/form.blade.php`
- `resources/views/admin/menu/index.blade.php`
- `resources/views/admin/menu/settings.blade.php`
- `resources/views/admin/promotions/form.blade.php`
- `resources/views/admin/promotions/index.blade.php`
- `resources/views/menu/_cards.blade.php`
- `resources/views/menu/index.blade.php`
- `resources/views/menu/qr.blade.php`
- `resources/views/menu/show.blade.php`
- `resources/views/orders/_summary.blade.php`
- `resources/views/orders/form.blade.php`
- `resources/views/orders/index.blade.php`
- `resources/views/orders/show.blade.php`
- `resources/views/orders/track.blade.php`
- `routes/cafe.php`
- `tests/CafeTestCase.php`
- `tests/Feature/CafeAccessTest.php`
- `tests/Feature/MenuFeaturesTest.php`
- `tests/Feature/OrderFeaturesTest.php`
- `tests/Feature/PricingFeaturesTest.php`
- `tests/Feature/PromotionPickupTest.php`
- `tests/bootstrap.php`
- `docs/CHANGED_FILES.md` (this generated inventory)

## Authentication preserved

32 protected source/configuration files are byte-identical, including the original authentication controllers/requests/middleware, User model, profile controller, auth views, four migrations, original tests, provisioning command and Composer files. Navigation and dashboards were extended in the modified files above.

## Test configuration

`phpunit.xml` now forces test-only environment values, including SQLite `:memory:`, so shell database settings cannot silently select a real database during the default tests. Dedicated MySQL QA uses an explicit separate configuration.

