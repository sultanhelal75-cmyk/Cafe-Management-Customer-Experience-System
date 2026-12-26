# Manual acceptance checks

## Features 11–20

Use a separate demo database. Set up demo menu and stock before creating the orders.

1. Create a counter order for a registered customer with one demo Latte & Brownie Moment. Collect BDT 500 in cash. Confirm the receipt shows BDT 360 before VAT, BDT 18 VAT, BDT 378 total and BDT 122 change.
2. Move through preparing and ready, then complete it. Check that the coffee balance is 982 g from an initial 1,000 g and that the customer has one stamp. A second submission must leave balances unchanged.
3. Review that order from the linked customer account. Check that the review appears in the staff dashboard and a second review is unavailable.
4. Reach five eligible orders. Add a Chocolate Brownie on a pending order, redeem it, and check the ice cream preparation message. Cancel before payment and verify the reward returns. At ten stamps repeat with a regular drink and an extra shot. Only the drink base is free.
5. Add stock from a supplier and record waste with a reason. Check both signed movement amounts and the low stock indicator. Try a waste amount greater than the balance.
6. Compare the admin report with the completed orders, then narrow the date range. Confirm the quantities, category ranking, net sales, discounts, VAT and payment totals.
7. At the end of testing, count the drawer and close the day. Only cash sales increase expected cash. Verify the difference, staff name and duplicate-day rejection. This prevents further payments for that day.

## Earlier checks

Run after setup on your MySQL instance. Record actual pass/fail results, not an assumed completion status. Use disposable accounts and never paste real passwords or one-use links into reports.

| Case | Action | Expected result |
| --- | --- | --- |
| Registration | Enter a new name, email, optional phone and matching strong passwords | Customer is stored; verification notice appears |
| Duplicate | Register an already-used email with different capitalization | Rejected; no extra account |
| Validation | Submit invalid email, short password, mismatched confirmation or bad phone | Clear errors; no account |
| Role forgery | POST `role=admin` to public registration | Rejected; no privileged account |
| Password storage | Inspect a disposable account's DB row | Hash stored; plain password absent |
| Verification | Follow the newest logged/emailed link in the logged-in browser | Email verified; own dashboard opens |
| Invalid link | Remove/change the signature or use a link for another account | Access denied |
| Login | Log in using correct and incorrect credentials | Correct succeeds; incorrect returns generic error |
| Login throttling | Make five failed attempts for the same email/IP, then use the correct password | Temporarily blocked; works after waiting |
| Role access | As a customer, open `/admin/dashboard` and `/staff/dashboard` directly | 403 on both |
| Staff access | As staff, open staff then admin dashboard | Staff works; admin is 403 |
| Remember me | Tick remember me, log in, close/reopen browser allowing persistent cookies | Account can be remembered; explicit logout clears it |
| Profile | Update own name/phone without changing email | Changes saved; verification retained |
| Email edit | Change email without current password, then with it | First rejected; second clears verification and sends a link |
| Password edit | Submit wrong current password, then correct one with a new valid password | First rejected; second saves and logs out |
| Other session | Log the same user into two browsers; change password in one | Other browser must log in again on a protected request |
| Recovery | Request reset for existing and unknown email | Same response text; only existing account gets a link |
| Reset | Use a valid reset link, then try it again | First succeeds; reuse fails |
| Expiry | Use an expired verification/reset link | Rejected; new link can be requested |
| Logout | Log out, then type a protected URL | Redirected to login |
| CSRF | Send a POST without the CSRF token outside automated-test bypass | 419; state unchanged |
| Mobile | Open forms at about 390px width and toggle navigation | Usable fields and buttons, no horizontal scrolling |
| JavaScript | Toggle show/hide password; also submit forms with JS disabled | Toggle works when enabled; core forms work without JS |

These original account checks remain applicable. Continue with the connected cafe scenarios below.


## Cafe features 1–10

Repeat on your own MySQL installation with disposable accounts. Record observed results and date rather than assuming this table is a completed student test log.

| Case | Action | Expected result |
| --- | --- | --- |
| Upgrade | Log in with an existing verified account after additive migration | Same role/profile/password work; feature links open |
| Public menu | Browse/filter/search without login | Correct branded catalog; no admin controls |
| QR | Set reachable APP_URL, download SVG and scan on another device | Correct `/menu` URL opens |
| Availability | Toggle Brownie sold out while another browser views menu | Brownie and dependent combo update within about 5 seconds |
| Stale menu | Submit an item that staff has just marked unavailable | Server rejects; no order created |
| Pricing | Edit price and VAT as admin, then attempt as staff/customer | Admin succeeds; other roles cannot edit prices |
| History | Create order, change catalog price/VAT/add-on name/price | Existing order retains original recorded charges |
| Counter | Create walk-in with two different items | Saved lines/quantities/total match server calculation |
| Duplicate submit | Resend same submission key as same staff user | One order and one coupon reservation |
| Add-ons | Two lattes, one extra shot per latte | Charges two shots; allowed add-ons only |
| Forged add-on | POST an add-on not assigned to that drink | Rejected without saving an order |
| Notes | Enter a preparation instruction containing `<script>` text | Stored as text and safely escaped |
| Combo | Create ordinary items then a two-item combo | Combo has independent bundle price; nested/duplicate components rejected |
| Pairing | Assign two desserts, make one unavailable | Only listed available dessert appears as suggestion |
| Happy hour | Create enabled current window; place order without coupon | Best eligible discount applies automatically |
| Window end | Set happy hour end before now and submit again | No expired discount applies |
| Coupon | Try lowercase valid, unknown, expired, disabled and below-minimum codes | Valid code normalized; invalid cases explain rejection |
| Quota | Limit coupon to one, place order, then try a second order | Second rejected; cancel unpaid first to release use |
| Preorder | Verified customer schedules 1 hour ahead | Saved order belongs to that customer with Dhaka pickup time |
| Pickup bounds | Try past, 5 minutes ahead and 8 days ahead | All rejected |
| Ownership | Customer directly opens/cancels another order's internal ID | Access denied; no disclosure/change |
| Cancel | Owner cancels pending unpaid order, then tries preparing/paid order | First succeeds; latter cases rejected |
| Status | Attempt skipped/backwards transition, then valid path | Invalid changes rejected; pending → preparing → ready works |
| Payment | Pay insufficient cash, then enough; attempt duplicate payment | First rejected; correct change; duplicate rejected |
| Completion | Complete before and after payment | Unpaid rejected; ready paid order completes |
| Tracking | Watch secret link in another browser while staff changes status | Polling shows new status; no customer contact details |
| Pending edit | Change quantity before payment; repeat after preparing | First reprices/replaces lines; second denied |
| Edit rollback | Edit to sold-out item or invalid coupon | Original lines, charges and coupon reservation remain intact |
| Roles | Try admin/counter endpoints with guest/customer/staff roles | Server enforces role, even when URL typed directly |
| Mobile | Use menu, builder and navigation at 390px | Readable controls, usable navigation, no horizontal overflow |

Card/mobile selections record a payment received elsewhere. Do not interpret them as a live payment-provider test. Test SMTP separately if you configure actual inbox delivery.
