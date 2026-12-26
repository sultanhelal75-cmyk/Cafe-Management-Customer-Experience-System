# Source changes from v0.2.0

35 new files, 29 updated files and 124 unchanged files. No previous files were removed. The existing authentication controllers, all previous migrations, dependency manifest and lock file are unchanged.

## New files

- `app/Console/Commands/SeedStockDemo.php`
- `app/Http/Controllers/CustomerCareController.php`
- `app/Http/Controllers/InventoryController.php`
- `app/Http/Controllers/ReportController.php`
- `app/Http/Controllers/SupplierController.php`
- `app/Models/DailyClosing.php`
- `app/Models/Feedback.php`
- `app/Models/InventoryItem.php`
- `app/Models/LoyaltyCard.php`
- `app/Models/Receipt.php`
- `app/Models/RecipeItem.php`
- `app/Models/RestockRecord.php`
- `app/Models/SalesReport.php`
- `app/Models/StockMovement.php`
- `app/Models/Supplier.php`
- `app/Models/WasteRecord.php`
- `app/Services/InventoryService.php`
- `app/Support/Quantity.php`
- `database/migrations/2026_12_23_000001_add_cafe_operations.php`
- `resources/views/care/feedback.blade.php`
- `resources/views/care/loyalty.blade.php`
- `resources/views/care/receipt.blade.php`
- `resources/views/dashboards/partials/operations.blade.php`
- `resources/views/orders/_care.blade.php`
- `resources/views/reports/closings.blade.php`
- `resources/views/reports/sales.blade.php`
- `resources/views/stock/_nav.blade.php`
- `resources/views/stock/index.blade.php`
- `resources/views/stock/recipes.blade.php`
- `resources/views/stock/show.blade.php`
- `resources/views/stock/suppliers.blade.php`
- `routes/operations.php`
- `tests/Feature/CustomerCareTest.php`
- `tests/Feature/InventoryTest.php`
- `tests/Feature/ReportingTest.php`

## Updated files

- `README.md`
- `app/Models/AddOn.php`
- `app/Models/MenuItem.php`
- `app/Models/Order.php`
- `app/Models/OrderAddOn.php`
- `app/Models/OrderItem.php`
- `app/Models/User.php`
- `app/Services/OrderService.php`
- `app/Services/PricingService.php`
- `docs/AI_USE_DRAFT.md`
- `docs/CHANGED_FILES.md`
- `docs/CHANGELOG.md`
- `docs/CODE_REFERENCE.md`
- `docs/DEPENDENCIES.md`
- `docs/EXPLANATION.md`
- `docs/FEATURES_1_TO_10.md`
- `docs/MANUAL_TESTS.md`
- `docs/TEST_REPORT.md`
- `docs/UPGRADE.md`
- `public/css/cafe.css`
- `public/js/cafe.js`
- `resources/views/dashboards/admin.blade.php`
- `resources/views/dashboards/customer.blade.php`
- `resources/views/dashboards/staff.blade.php`
- `resources/views/orders/_summary.blade.php`
- `resources/views/orders/show.blade.php`
- `resources/views/orders/track.blade.php`
- `routes/web.php`
- `tests/Feature/MenuFeaturesTest.php`
