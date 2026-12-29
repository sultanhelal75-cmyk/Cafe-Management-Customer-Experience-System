# MVC and class-diagram alignment

## Request trace

For a new counter order, `routes/cafe.php` applies authentication, current-session, verified-email and staff/admin middleware. `OrderRequest` validates IDs, quantities, time format and allowed fields. `OrderController::store` calls `OrderService`. The service asks `PricingService` to read/lock catalog and promotion records, calculates the quote, saves related models atomically, then the controller redirects to a Blade summary. JavaScript makes the form interactive and can request a quote, but it cannot choose the charged price or grant a role.

| Layer | Responsibility | Files |
| --- | --- | --- |
| Model | Data, relationships and relevant domain methods | `app/Models` |
| View | Escaped presentation and user interaction | `resources/views`, `public/css/cafe.css`, `public/js/cafe.js` |
| Controller | Request flow, authorization coordination and responses | `app/Http/Controllers` |
| Validation | Field rules and normalized promotion input | `app/Http/Requests` |
| Supporting domain services | Reusable cross-model pricing and transactional order workflow | `app/Services/PricingService.php`, `OrderService.php` |
| Supporting utilities | Exact monetary arithmetic and QR encoding | `app/Support/Money.php`, `app/Services/QrCode.php` |

Services support MVC; business calculations are kept out of Blade and do not turn a controller into the entire application.

## Diagram relationships implemented

The supplied 21-class model is preserved as `class_diagram_model.json` for reference. All 21 classes are present. A stock movement model also records individual balance changes for the stock history.

| Diagram relationship | Laravel implementation |
| --- | --- |
| User remains one class with a role | Existing `User` model unchanged; no Admin/Staff/Customer subclasses |
| DigitalMenu aggregates 0..* MenuItems; item belongs to 0..1 menu | Nullable `menu_items.digital_menu_id`, `DigitalMenu::items`, `MenuItem::menu`; deleting a menu would unlist items |
| Combo generalizes MenuItem | `Combo extends MenuItem`, shared `menu_items` table and `kind=combo` scope |
| Combo aggregates at least two ordinary items | `combo_menu_item` pivot, validation requires 2–8 distinct regular items; components remain independently sellable |
| Customer User places 0..* Orders; an Order may be a walk-in | Nullable `orders.customer_id` references existing `users.id`; customer role checked |
| Order composes 1..* OrderItems | `Order::items`; create requires at least one line, child FK cascades on owner deletion |
| OrderItem composes 0..* OrderAddOns | `OrderItem::addOns`; selected-add-on rows belong to one line and cascade with it |
| OrderItem references one MenuItem; OrderAddOn references one AddOn | Restricted catalog foreign keys preserve history; snapshots retain original charged values |
| MenuItem allows 0..* AddOns and AddOn can serve many items | `add_on_menu_item` pivot |
| Order applies at most one Promotion | Nullable `promotion_id` plus applied promotion snapshots on the order |
| Coupon and HappyHour generalize Promotion | `Coupon extends Promotion`, `HappyHour extends Promotion`; shared `promotions` table with kind scopes |

`MenuItem::suggestPairing()` uses a small self-referencing pivot containing admin-curated dessert suggestions. The diagram shows this method, and the pivot supplies its data without introducing another business class. Snake_case columns map conceptual camelCase attributes. Fields omitted from the simple conceptual diagram, such as technical keys and timestamps, support persistence and safety rather than new features.

`qr_url` is derived from `APP_URL` and `/menu`; it is not an independently stored value that could become stale. `calculateTotal`, `confirmOrder`, `updateStatus`, `schedulePickup`, `recordPayment`, `setAvailability`, `updatePrice`, `generateQR`, `validate`, `isActive` and `calculateDiscount` correspond to diagram operations. Transactional methods delegate to the shared service where multiple models are involved.

## Order and stock workflow

`routes/operations.php` adds verified account and role checks. `CustomerCareController` limits access to the owner or counter team. The private walk-in receipt uses the existing tracking token. A unique order ID on receipts and feedback prevents duplicates.

`OrderService` creates the receipt during payment. On completion, it locks the order and runs `InventoryService` and `LoyaltyCard` in the same transaction. Quantities use integer thousandths. A combo uses one recipe per component. Each add-on uses its own quantity multiplied by the number of ordered servings. An unconfigured add-on has no stock link until the admin selects an inventory item.

Inventory items hold the balance. `RecipeItem` links menu items to ingredients and supplies. Each delivery, waste entry, opening balance or sale also creates a stock movement with the balance after posting. Stock rows are locked in ID order. A shortage rolls back the entire completion. The paid order stays ready for another attempt.

A linked customer can use an unlocked reward once per card. Pending order edits and unpaid cancellations release the reward. The next qualifying purchase starts another card once the full card has both rewards used and paid. The fifth reward uses a brownie dessert line, and the tenth uses a regular drink. Only one base price is discounted before VAT.

`SalesReport` groups stored sales by date, payment method, product and category. It computes results on demand. `DailyClosing` records the operator and links the day's paid orders to a single closing. The payment and closing operations lock the same cafe record, preventing a payment from slipping into a closed day.

## Price calculation example

Two Cafe Lattes at BDT 250, each with one BDT 60 extra shot:

```text
Subtotal:        (250.00 + 60.00) × 2 = 620.00
10% coupon:                           -62.00
Taxable amount:                       558.00
5% illustrative VAT:                   27.90
Total:                                585.90
Cash received:                        600.00
Change:                                14.10
```

Money is stored in DECIMAL columns and calculated as integer hundredths by `Money`. Percentage values also use hundredths-of-percent. Half-up rounding is explicit. For mixed VAT rates, an order discount is distributed proportionally across lines; leftover cents go to the largest remainders, ensuring the line discounts equal the exact order discount. VAT is then rounded per line after discount. These are application rules to confirm with the cafe, not a claim about a statutory VAT rate or tax treatment.

## Order consistency

- Creation, pending edits, payments and status changes run in DB transactions.
- Catalog/add-on/promotion rows are locked before order creation; the coupon is checked and incremented while locked. A two-process MySQL test verified a quota of one produces one accepted order.
- A unique submission UUID makes repeat submissions from the same creator return the same order. Another creator cannot reuse it.
- Editing a pending unpaid order releases its former coupon, requotes and reserves the new one in the same transaction. Any failure rolls everything back, including the former lines and coupon use.
- The allowed path is pending → preparing → ready → completed. An unpaid order may be cancelled before completion. Customers may cancel only their own pending unpaid order; ownership and state are rechecked under the lock.
- Completion requires payment. Payment is recorded once; cash must cover the total. Paid cancellation is rejected because refunds are not in this increment.
- Public tracking uses a random 48-character bearer token instead of an enumerable order ID. It shows order items/totals and status but omits customer contacts/internal IDs. Protect the link like a private order reference.

## Retained authentication

`User`, its account migration, authentication controllers/requests, role middleware, provisioning command and all 55 original tests are retained unchanged. Passwords use Laravel's hashed cast; role injection is rejected. Login regenerates sessions and limits attempts. Signed verification links and password-broker reset links expire after 60 minutes; reset tokens are single-use. Recovery gives the same response for known/unknown email. Email changes require the current password and renewed verification. Password changes rotate the remember token and invalidate stale sessions.

Navigation and dashboards gained feature links. The existing auth forms still use the same routes and behavior. All state-changing forms include CSRF tokens, updates use PATCH method spoofing, and Blade escapes user/catalog content.

## Live UI and QR

`cafe.js` retains the original password toggles and back/forward-cache refresh. New code builds order lines using DOM APIs, fetches a server quote and polls public menu/tracking endpoints every five seconds while visible. The menu response is rendered by escaped server-side Blade. JavaScript is needed for the dynamic order builder; public menu and authentication still render on the server.

The self-contained QR encoder supports byte mode, version 5, error correction L, mask 0, 37×37 modules and a four-module quiet zone, with a maximum of 106 input bytes. It adds Reed–Solomon error-correction bytes and format bits before placing the symbol. The brand label is outside the scan area. It does not implement arbitrary QR versions or mask optimization. Independent ZXing decoding tested regular, query-string, maximum-length and UTF-8 menu URLs.

## Understand before submitting

Trace an order end to end, explain each relationship and distinguish a catalog AddOn from a purchased OrderAddOn snapshot. Change a price after an order and show that history stays unchanged. Explain why a hidden total is untrusted, why coupon locking matters and why discounts precede VAT here. Repeat tests locally, make meaningful team changes and record actual Git/sprint work. Complete the AI disclosure only after the team has actually reviewed and understood its submission.
