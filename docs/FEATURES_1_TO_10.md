# Feature acceptance and code map

Status: implemented in this increment, with automated/integration checks described in `TEST_REPORT.md`. Run the manual checks locally too. The faculty retains final authority over feature approval/counting.

| No. | Acceptance criteria | Main code |
| --- | --- | --- |
| 1 | Guest can browse/filter/search a branded menu, view item details and download a QR that encodes the configured menu URL. Admin can edit menu name/tagline. | `DigitalMenu`, `MenuController`, `QrCode`, `views/menu`, admin settings |
| 2 | Staff/admin toggles availability. Menu updates by polling. Sold-out item or combo component prevents submission even if an older page showed available. | `MenuItem::effectiveAvailable`, availability action, `PricingService`, `cafe.js` |
| 3 | Admin can set a non-negative price and 0–100% VAT with at most two decimals. Server calculates exact totals and existing orders retain charged values. | `MenuItemRequest`, `Money`, `PricingService`, order snapshot columns |
| 4 | Staff/admin enters a walk-in or existing-customer order, adds/edits lines while pending/unpaid, records a received payment and sees correct cash change. Duplicate submission creates one order. | `OrderController`, `OrderService`, `OrderRequest`, `views/orders` |
| 5 | Staff follows permitted transitions; unpaid completion/invalid reversal is rejected. Secret customer tracking link polls status without exposing customer contact details. | `Order::updateStatus`, `OrderService::status`, tracking routes/view/JS |
| 6 | Only an item's allowed, available add-ons can be purchased. Add-on quantities repeat per ordered unit. Preparation notes belong to the order line. | `AddOn`, item/add-on pivot, `OrderAddOn`, pricing and builder |
| 7 | Combo inherits MenuItem; admin selects 2–8 distinct ordinary components and a bundle price/VAT. Nested combos are rejected. Sold-out components disable a combo. Only listed, available curated desserts are suggested. | `Combo`, component/pairing pivots, `suggestPairing`, menu form/detail |
| 8 | Without a coupon, the best eligible enabled happy hour applies automatically at submission; start is inclusive and end exclusive. No discount remains after the window. | `HappyHour extends Promotion`, `isActive`, `PricingService` |
| 9 | Verified customer schedules a pickup 15 minutes–7 days ahead, views only their orders and cancels only their pending unpaid order. Staff sees pickup details in the counter workflow. | `pickup_at`, `OrderService::checkPickup`, ownership checks, customer routes |
| 10 | Coupon validates normalized code, window, minimum pre-VAT spend, enabled flag and remaining quota. One promotion applies, quota cannot be exceeded by simultaneous orders, and unpaid cancellation releases a use. | `Coupon extends Promotion`, pricing locks, reservation/release in transaction |

## Connected data flow

A public menu item links to the pickup builder. The builder submits item/add-on IDs and quantities. Server pricing reads the current catalog, validates combo availability, picks one promotion, allocates the discount, adds VAT and creates order/line/add-on snapshots. Staff uses that same order for payment and status. The tracking link reads that same record, so there is no separate or inconsistent customer order copy.

## Explicit boundaries

- Availability switches are manual; there is no ingredient inventory yet.
- Combos use a fixed set of ordinary components, one bundle VAT rate and no per-component add-on customization.
- Happy hour is one dated window per record, evaluated at submission; no recurring calendar or background scheduler is introduced.
- Pickup selection validates a time range, not slot capacity or ingredient reservation.
- Coupons are percentage discounts with one overall usage limit; per-customer limits, refunds and loyalty interactions are future work.
- Record payment only after the operator has received it. There is no online checkout integration, split payment or refund workflow.
- Features 11–20 are not represented as completed modules/routes.
