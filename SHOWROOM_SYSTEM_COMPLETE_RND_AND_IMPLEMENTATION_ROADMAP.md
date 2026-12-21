# Complete Vehicle Showroom Management System — R&D, Module-Wise Audit & Implementation Roadmap

> **Document Purpose:** Complete, source-code-verified Research & Development (R&D) audit and phased implementation roadmap to transform the existing Laravel + Inertia.js + Vue.js Vehicle Showroom Management System into a mature, financially accurate, client-ready product.
>
> **Audit Policy:** No source code, database schema, routes, or business logic were modified during this phase. All findings below are strictly verified against the actual files read from the repository. Where a file could not be read (e.g., directory listings, exact migration filenames, or `composer.json`/`package.json` because shell commands were restricted in this session), it is explicitly marked as *Requires Direct File Verification* rather than assumed.

---

## A. System Overview

### A.1 Existing Architecture

| Layer | Verified Implementation |
|---|---|
| **Backend Framework** | Laravel (PHP 8+, `HasMiddleware` controller pattern, `Route::resource`, Eloquent ORM) |
| **Frontend Stack** | Inertia.js + Vue 3 (`<script setup>`), Ziggy (`ZiggyVue`), Vite (`import.meta.glob("./Pages/**/*.vue")`), Tailwind CSS, RTL/locale support (`resources/js/app.js`) |
| **Auth & RBAC** | Session auth (`routes/auth.php`), Google & Facebook OAuth (`GoogleAuthController`, `FacebookAuthController`), Spatie Permissions (`App\Support\Permissions`, `HasRoles` on `User`), `OwnerScope` helper |
| **Media & Audit** | Spatie MediaLibrary (`InteractsWithMedia`, `/media/{media}/{conversion?}`), Spatie Activitylog (`LogsActivity` on select models, `ActivityLogController`) |
| **Localization** | `LocaleController`, `TranslationController`, `TranslatesDatabaseContent` trait, `useI18n` composable, `Asia/Karachi` hardcoded timezone across financial controllers/services |
| **Financial Precision** | `App\Support\Money` integer minor-unit helper (2 decimals, non-negative input regex `/^\d+(?:\.\d{1,2})?$/`) |
| **Public Site / CMS** | Separate `routes/public-site.php` (`home`, `vehicle`, `client`, `team`, `service`, `gallery`, `about`, `contact`, legal pages, `sitemap.xml`) |
| **API Layer** | `routes/api.php` exists with Sanctum middleware group, but **all API routes are currently commented out** |
| **App Name / Branding** | `resources/js/app.js` defaults to `"Technofog Digital Drive"`; receipt headers reference `asset('images/technofog.png')` and inconsistent config keys (`config('showroom.*')` vs `config('services.showroom.*')`) |

### A.2 All Discovered Modules (from `routes/web.php` & Controllers)

1. **Dashboard & Analytics** (`DashboardController`, `Pages/Dashboard.vue`)
2. **Vehicle Categories** (`CategoryController`, `Category`)
3. **Brands** (`BrandController`, `Brand`)
4. **Vehicle Models** (`VehicleModelController`, `VehicleModel`)
5. **Vehicle Management & Inventory** (`VehicleController`, `Vehicle`, `VehicleStatusHistory`)
6. **Parties (Customers & Suppliers/Sellers)** (`PartyController`, `Party`)
7. **Purchase Management** (`PurchaseController`, `Purchase`, `Pages/Purchases/Create.vue`)
8. **Booking Management** (`BookingController`, `BookingService`, `Booking`)
9. **Sale Management** (`SaleController`, `SaleService`, `Sale`, `Pages/Sales/Create.vue`)
10. **Payments & Receipts (Central Ledger)** (`PaymentHistoryController`, `PaymentService`, `Payment`)
11. **Expense Categories & Expenses** (`ExpenseCategoryController`, `ExpenseController`, `ExpenseCategory`, `Expense`)
12. **Reports & CSV Export** (`ReportController`)
13. **Users & Roles / Permissions** (`UserController`, `RoleController`, `App\Support\Permissions`)
14. **Activity Logs & 404 Logs** (`ActivityLogController`, `NotFoundLogController`)
15. **CMS / Public Website Modules** (`ServiceController`, `GalleryController`, `ClientController`, `TeamController`, `FaqController`, `PublicSitePageController`, `PublicSiteRecordController`, `SitemapController`)
16. **Profile, Auth, OAuth & Localization** (`ProfileController`, `GoogleAuthController`, `FacebookAuthController`, `LocaleController`, `TranslationController`, `MediaController`)

### A.3 System Maturity Assessment

| Dimension | Rating | Summary |
|---|---|---|
| **Overall Maturity** | **Intermediate / Beta (Needs Critical Fixes)** | Strong foundational ledger architecture (`PaymentService`, `Money` minor units, `DB::transaction` + `lockForUpdate()`, booking expiry & token resolution, polymorphic payments). However, critical workflow bugs, permission collisions, security exposure, and missing real-world showroom modules block production readiness. |
| **Financial Integrity** | **6.5 / 10** | Core payment creation/locking is solid, but `PartyController@show` omits `purchase_reversal` when computing supplier `totalPayable`, `SaleController@store` reads `price_note` instead of `price`/form input, `cash_book` duplicates `payment_history` with no accounts/opening balance, and no edit/reversal workflow exists for purchases/expenses. |
| **Security & RBAC** | **5 / 10** | **Critical:** Vehicle permissions are literally aliased to `'view vehicle model'` etc. in `App\Support\Permissions`; public unauthenticated `/clearCache` route exists in `routes/web.php`; `Vehicle` uses `$guarded = []`; `ActivityLogController` allows permanent deletion of audit logs. |
| **Performance & Scalability** | **5 / 10** | `DashboardController` and `ReportController` load entire tables into PHP memory via `->get()->sum(...)`. `PurchaseController@show` executes an N+1 query inside `->through(...)` to compute running due balances; `SaleController@show` re-sorts the entire payment collection once per paginated row. |
| **Real-World Showroom Coverage** | **6 / 10** | Covers single-vehicle purchase/booking/sale/expense/payment well. Missing: Settings UI/config (`config/showroom.php` does not exist), Cash & Bank Accounts, Workshop/Service Job Cards (`ServiceController` is CMS only), Installment/Financing Plans, Trade-In/Exchange, Document Vault, Test Drives/Inquiries, Commission/Broker Tracking, and Backup/Audit hardening. |

---

## B. Module-Wise Audit

### B.1 Summary Audit Matrix

| Module | Existing Functionality | Current Status | Missing / Incorrect Functionality | Required Changes | Priority |
|---|---|---|---|---|---|
| **Dashboard & Analytics** | Role-gated KPIs, vehicle status counts, monthly gross/net profit, recent vehicles/sales/purchases/payments, quick actions | **Needs Improvement** | Loads full tables into memory (`->get()->sum`); `OwnerScope` applied to vehicles only, not purchases/sales/expenses; legacy `blogs`/`contents.index` widget in `Dashboard.vue`; no charts, aging, or alerts for expiring bookings/dues | Replace in-memory sums with SQL aggregates; standardize `OwnerScope` policy; remove dead `blogs` card; add charts & actionable alerts | **High** |
| **Vehicle Categories** | CRUD, slug generation, media upload, `status_checking`, soft delete, `LogsActivity`, `OwnerScope` | **Partially Implemented** | `show()` authorizes `SHOW_CATEGORY` then calls `edit()` which requires `EDIT_CATEGORY` (403 for view-only users); no guard against deleting category in use by vehicles/models | Separate `show()` or render read-only view; add in-use deletion guard | **Medium** |
| **Brands** | CRUD, slug, `type`, media, `status_checking`, soft delete, `LogsActivity`, `OwnerScope` | **Partially Implemented** | `show()` calls `edit()` requiring `EDIT_BRAND`; no guard against deleting brand in use by models/vehicles | Separate `show()` view; add in-use deletion guard | **Medium** |
| **Vehicle Models** | CRUD linked to `brand_id` & `category_id`, media, `status_checking`, soft delete, `LogsActivity` | **Partially Implemented** | Validation doesn't require `whereNull('deleted_at')` on brand/category or matching vehicle `type`; `show()` calls `edit()`; no in-use deletion guard; **shares permissions with Vehicles** | Fix validation rules; add in-use deletion guard; separate permissions from Vehicles | **High** |
| **Vehicle Management & Stock** | Full car/bike specs, media gallery, `inspection_pdf`, status (`available`/`booked`/`sold`), `VehicleStatusHistory` observer, soft delete | **Incorrect Workflow** | **CRITICAL:** `Permissions::VIEW_VEHICLE` etc. are copy-pasted as `'view vehicle model'`; `show()` calls `edit()` (403 for view-only); `$guarded = []` mass-assignment risk; `purchase_price` missing from `$casts`; manual `status` dropdown on vehicle form can bypass Purchase/Booking/Sale workflows; no uniqueness check on `chassis_number`/`engine_number`/`registration_number`; no `LogsActivity` | Create distinct vehicle permissions; lock `status` to workflow transitions; cast `purchase_price`; switch to `$fillable`; add unique constraints on chassis/engine/reg; add `LogsActivity`; create dedicated `Vehicles/Show.vue` with lifecycle timeline | **Critical** |
| **Purchase Management** | Single-vehicle purchase invoice (`PUR-YYYYMMDD-NNNNNN`), supplier link, `additional_charges`, initial payment, subsequent payments, receipt, attachment | **Incorrect Workflow** | `store()` validates `purchase_price` then **ignores it**, requiring `vehicle.purchase_price` to be pre-filled; `Purchases/Create.vue` makes `purchase_price` `readonly`; uses non-existent `config('showroom.*')`; `show()` has **N+1 query** calculating running balance per row; no purchase cancellation/return/edit; no inline vehicle creation during purchase | Support editable `purchase_price` (synced back to vehicle or entered during purchase); allow inline/linked vehicle registration; fix config keys; fix N+1 running balance; add purchase reversal/return workflow | **Critical** |
| **Booking Management** | Active booking (`BOK-YYYYMMDD-NNNNNN`), expiry timestamp, lazy `expireDueBookings()`, token payment, cancel with refund, resolve expired token (refund/retain), convert to sale | **Partially Implemented** | Expiry is **lazy-only** (only runs when someone hits booking/purchase/sale controllers, no scheduled command); no `booking_token`/`booking_refund` reversal support in `PaymentService`; no partial token top-up or booking extension; `receipt()` only returns JSON (no dedicated print page); showroom details missing phone/email/address; no booking expiry notification | Add scheduled Artisan command for auto-expiry + notifications; add dedicated `Bookings/Receipt.vue`; add booking extension/additional token payments; pass full showroom details | **High** |
| **Sale Management** | Sale invoice (`SAL-YYYYMMDD-NNNNNN`), booking conversion with token credit, discount, partial payments, cancellation with refund, profit calc, password-protected receipt | **Incorrect Workflow** | **CRITICAL:** `store()` validates `sale_price` then **ignores it**, reading `$vehicle->price_note` (a text note!) instead of `price`/submitted value; `Sales/Create.vue` locks `sale_price` `readonly` from `price_note`; `receipt()` uses `session()->pull()` (refresh causes 403); `show()` re-sorts all payments inside `->through()`; uses `config('services.showroom.*')` which doesn't exist; no installment plan, tax/VAT, or delivery note | Use `$vehicle->price` as default and accept validated editable `sale_price` on submit; fix receipt session/verification UX; fix running balance loop; unify showroom settings; add tax, installment schedule, and delivery note | **Critical** |
| **Customer & Seller Management (Parties)** | Unified `parties` table (`is_customer`, `is_supplier`), CNIC formatting/uniqueness, phone normalization/uniqueness, profile with purchase/sale history | **Incorrect Workflow** | **CRITICAL:** `PartyController@show` calculates `totalPayable` summing only `payment_type='purchase' AND direction='out'`, **ignoring `purchase_reversal` (`direction='in'`)**! Also no deletion guard if party has purchases/sales/bookings; no running-balance **ledger statement** (with dates, debits, credits, payments, reversals, printable PDF/CSV); no credit limit or seller/customer documents (CNIC scan) | Fix `totalPayable` to use `purchase - purchase_reversal` (SQL aggregate or shared helper); block deleting parties with transactions; build printable **Customer & Seller Ledger** statement; add CNIC attachment upload | **Critical** |
| **Payments & Receipts (Central Ledger)** | Polymorphic `payments` table (`PAY-YYYYMMDD-NNNNNN`), `direction` (`in`/`out`), `PaymentService` locking, reversals with reason, filtering, summary totals, receipt | **Partially Implemented** | Cannot reverse `booking_token`/`booking_refund` via `PaymentHistoryController`; no **cash/bank account** linkage (`account_id`); no **receipt voucher creation** outside invoice screens (e.g., lump-sum party settlement); `method` is hardcoded string array without bank/cheque clearing status (PDC management) | Add `accounts` (Cash/Bank) linkage; support cheque status (`pending`/`cleared`/`bounced`); allow standalone party payment allocation (FIFO/manual); allow audited booking payment adjustment | **High** |
| **Expenses Management** | `expense_categories` (`vehicle` vs `general` type locked when in use), `EXP-YYYYMMDD-NNNNNN`, immediate full payment, partial payment route, attachment | **Partially Implemented** | On `store()`, expense is always created with **full immediate payment** — cannot record unpaid/credit vendor expense (even though `recordPayment` route exists!); no expense edit/cancellation/void workflow; no payee/vendor (`party_id`) link for workshop mechanics/vendors; no printable expense voucher | Add optional `initial_payment` (0 to full) for credit expenses; add `party_id` (vendor/payee); add expense void/reversal workflow; add printable voucher | **Medium** |
| **Cash and Bank Management** | **None** — `cash_book` report simply mirrors `payment_history` | **Not Implemented** | No Cash/Bank Accounts table, no opening balance, no running balance, no inter-account transfers (Cash ↔ Bank deposits/withdrawals), no bank reconciliation, no petty cash drawer | Create `accounts` (`cash`/`bank`), `account_transfers`, opening balances, link `payments.account_id`, build true Cash Book & Bank Ledger | **High** |
| **Vehicle Documents & Images** | Main image, gallery (max 10), `inspection_pdf` via Spatie MediaLibrary, `document_status` enum (`available`/`pending`/`not_available`) | **Partially Implemented** | Only supports a single `inspection_pdf` and one coarse `document_status` string — no structured document checklist (Registration Book/Smart Card, Token Tax, Auction Sheet, Import/Custom Docs, Excise File, Transfer Deed, Insurance, CNIC copy), expiry dates, or handover tracking | Create `vehicle_documents` table with document type, file, status, expiry date, received/handed-over flags, and audit trail | **High** |
| **Vehicle History** | `VehicleStatusHistory` model & observer recording `from_status`, `to_status`, `source_type`, `source_id`, `changed_at` | **Partially Implemented** | Good foundation, **but** no dedicated Vehicle Detail timeline UI showing combined status transitions + purchase + bookings + expenses + sale + payments + document changes; no ownership/transfer history or odometer history | Build unified **Vehicle Lifecycle Timeline** on `Vehicles/Show.vue` aggregating all related modules | **Medium** |
| **Services Management** | `ServiceController` manages **CMS service pages** (thumbnail, banner, `og_image`, `meta_title`, FAQs, CTA) | **Not Implemented** *(Showroom Workshop)* | Misalignment: existing module is for public website marketing pages, **not** showroom vehicle servicing/detailing/inspection job cards or after-sales service orders | Keep CMS `services` for public website; add separate **Workshop / Job Cards** module (Optional/Should Have) linked to vehicle expenses | **Medium** |
| **Teams & Users** | `UserController` (CRUD, role assignment, profile image, `OwnerScope`), `TeamController` (public website CMS team profiles) | **Incorrect Workflow** | **CRITICAL BUG:** `UserController@edit(string $id)` references undefined variable `$request` on line 92 (PHP runtime crash!); `UserController@show` authorizes `SHOW_USER` then calls `edit()` requiring `EDIT_USER`; password min length is `6` (weak); no deactivation enforcement middleware checking `status_checking === 'inactive'` | Fix `edit(Request $request, string $id)`; separate `show()`; enforce `status_checking` active check on login/middleware; strengthen password rule | **Critical** |
| **Roles & Permissions** | Spatie Permission integration, `RoleController`, `Permissions` constants/groups, superadmin protection, permission change activity logs | **Incorrect Workflow** | **CRITICAL:** `VIEW_VEHICLE`/`CREATE_VEHICLE`/`EDIT_VEHICLE`/`SHOW_VEHICLE`/`DELETE_VEHICLE` all equal `'view vehicle model'` etc.; `RoleController@permissionGroups()` writes to DB (`Permission::firstOrCreate`) during GET requests; `RoleController@show()` calls `edit()` | Give Vehicles distinct permission strings + migration/seeder; move permission seeding out of GET request; fix `show()` | **Critical** |
| **Reports** | 12 reports (`stock`, `purchases`, `sales`, `vehicle_profit`, `monthly_pl`, `vehicle_expenses`, `general_expenses`, `customer_receivables`, `supplier_payables`, `payment_history`, `cash_book`, `monthly_summary`) + CSV export with formula-injection protection (`csvSafe`) | **Needs Improvement** | `cash_book` is identical to `payment_history` (no opening/running balance); loads ALL records into PHP memory before paginating in-memory (`LengthAwarePaginator`); single permission `VIEW_FINANCIAL_REPORT` gates operational & profit reports together; missing Aging Report (30/60/90 days), Booking Summary Report, Tax Report, PDF export | Move pagination/aggregation to SQL; build true Cash Book with opening/running balance; split report permissions; add Aging, Bookings, and PDF exports | **High** |
| **Settings** | **None** — no `settings` table/controller/UI; `config/showroom.php` does not exist; `config/services.php` has no `showroom` key | **Not Implemented** | Hardcoded `'Technofog'` / `asset('images/technofog.png')` / `Asia/Karachi` across controllers; `PurchaseController` reads `config('showroom.*')` while `SaleController` reads `config('services.showroom.*')` (both return null/empty!) | Create `settings` table + `SettingController` + UI (name, logo, phone, email, address, currency, timezone, tax, invoice prefixes, default booking expiry days, terms & conditions) | **Critical** |
| **Invoices & Printing** | `Purchases/PaymentReceipt.vue`, `Sales/Receipt.vue`, `Sales/PaymentReceipt.vue`, `Payments/Receipt.vue` | **Partially Implemented** | Missing `Bookings/Receipt.vue` (JSON only); missing printable **Purchase Invoice**; missing printable **Delivery Note / Gate Pass** and **Sale Agreement**; inconsistent showroom header data; `Sales/Receipt` session `pull()` blocks refresh | Create unified printable Invoice/Receipt layout powered by Settings module; add Purchase Invoice, Booking Receipt, Delivery Note, Ledger Statement, and fix `Sales/Receipt` refresh | **High** |
| **Audit Logs & Security** | `ActivityLogController` (superadmin-only), `NotFoundLogController`, `ActivityLogger` for roles | **Needs Improvement** | **Public unauthenticated `/clearCache` route** in `routes/web.php`! `ActivityLogController` lets superadmin delete/clear ALL audit logs permanently; core financial models (`Vehicle`, `Purchase`, `Sale`, `Booking`, `Payment`, `Expense`, `Party`) do not use `LogsActivity` trait | Remove/protect `/clearCache`; make audit logs append-only (or archive only); add `LogsActivity` to all financial & inventory models | **Critical** |

---

### B.2 Detailed 12-Point Audit Notes for Core Modules

#### 1. Vehicle Management (`VehicleController`, `app/Models/Vehicle.php`)
1. **Purpose:** Central inventory registry for cars & bikes with specs, pricing, media, inspection PDF, and lifecycle status.
2. **Implemented:** CRUD, dynamic car vs bike field validation (`isBikeCategory()`), Spatie MediaLibrary single image + gallery (max 10) + inspection PDF, auto title/slug generation, `VehicleStatusHistory` observer.
3. **Existing Workflow:** Form submits directly to `vehicles.store` / `vehicles.update` with manual `status` (`available`/`booked`/`sold`), optional `price`, `purchase_price`, and `price_note`.
4. **Working Correctly:** Car/bike conditional validation, media conversions, `VehicleStatusHistory` automatic tracking on status changes, soft deletes.
5. **Partially Implemented:** `document_status` flag (`available`/`pending`/`not_available`), inspection summary/PDF.
6. **Missing:** Unique constraints/validation on `chassis_number`, `engine_number`, `registration_number`; dedicated `Vehicles/Show.vue` with lifecycle & P&L tab; structured document vault; `LogsActivity` trait.
7. **Incorrect Logic:** `Permissions::VIEW_VEHICLE`..`DELETE_VEHICLE` are aliased to `'view vehicle model'`..`'delete vehicle model'`; `show()` requires `EDIT_VEHICLE` via `$this->edit($id)`; manual `status` dropdown allows marking a vehicle `sold` or `booked` without a Sale/Booking record; `Sales/Create.vue` reads `price_note` instead of `price`.
8. **Needs Modification:** Separate permissions, lock `status` to read-only (controlled by workflows), cast `purchase_price => 'decimal:2'`, replace `$guarded = []` with explicit `$fillable`, add `chassis_number`/`engine_number`/`registration_number` uniqueness.
9. **New Functionality:** Vehicle detail dashboard (specs + purchase + expenses + bookings + sale + profit + documents + timeline), bulk status/price update, QR code/stock tag.
10. **Integration:** Source of truth for Purchases, Bookings, Sales, Vehicle Expenses, Payments, Reports, and Public Website listings.
11. **Implementation Approach:** New migration for unique nullable indexes + `permissions` migration; dedicated `Vehicles/Show.vue`; workflow guard in `VehicleController@update`.
12. **Testing Requirements:** Permission isolation tests (model-only user cannot access vehicles), duplicate chassis/engine rejection, manual status override blocked, soft-deleted vehicle visibility in historical invoices/reports.

#### 2. Purchase Management (`PurchaseController`, `app/Models/Purchase.php`, `Pages/Purchases/Create.vue`)
1. **Purpose:** Record vehicle acquisitions from suppliers/sellers, capture purchase price + additional charges, track payable balance and supplier payments.
2. **Implemented:** Invoice generation (`PUR-YYYYMMDD-NNNNNN`), `lockForUpdate()` duplicate purchase prevention, initial & subsequent payments, private attachment storage (`local` disk), receipt view.
3. **Existing Workflow:** Vehicle must be created *first* with `purchase_price > 0` → go to Purchases → select supplier + vehicle (`purchase_price` is `readonly`) → add additional charges/initial payment → save.
4. **Working Correctly:** Transaction safety, duplicate prevention, private attachment download, payment allocation validation (`<= due`).
5. **Partially Implemented:** Receipt showroom details (calls missing `config('showroom.*')`).
6. **Missing:** Purchase edit/cancellation/return, inline vehicle creation during purchase, printable Purchase Invoice (separate from Payment Receipt), itemized additional charges breakdown.
7. **Incorrect Logic:** `PurchaseController@store` validates `purchase_price` from request but ignores it in favor of `$vehicle->purchase_price`; `PurchaseController@show` runs an N+1 query (`$purchase->payments()->get()`) inside `->through()` for every payment row.
8. **Needs Modification:** Allow entering/editing `purchase_price` during purchase (syncing to `vehicle.purchase_price`); fix N+1 running balance computation (compute once before mapping); unify showroom config.
9. **New Functionality:** Purchase cancellation/reversal (if vehicle not sold/booked), quick-create supplier modal, quick-create vehicle flow, printable Purchase Invoice.
10. **Integration:** Updates `Vehicle.purchase_price` & `VehicleStatusHistory`; creates `Payment` (`direction='out'`); feeds Seller Ledger, Stock Report, and Vehicle P&L.
11. **Implementation Approach:** Refactor `PurchaseController@store` to accept validated `purchase_price`; extract running-balance helper; add `PurchaseService::cancel()`.
12. **Testing Requirements:** Purchase without pre-filled vehicle price, overpayment rejection, duplicate purchase rejection, running balance accuracy across partial payments & reversals, seller payable reconciliation.

#### 3. Booking Management (`BookingController`, `BookingService`, `app/Models/Booking.php`)
1. **Purpose:** Reserve an available vehicle for a customer for a limited period against an advance/token payment.
2. **Implemented:** `BOK-YYYYMMDD-NNNNNN`, atomic lock preventing double booking, token payment in central ledger, lazy auto-expiry (`expireDueBookings()`), cancellation with full refund, expired token resolution (`refund`/`retain`), conversion to Sale.
3. **Existing Workflow:** Select customer + available vehicle → set expiry + token amount + payment method → vehicle becomes `booked` → later cancel, expire+resolve, or convert to sale.
4. **Working Correctly:** Concurrency locking, token accounting, status synchronization via `BookingService::synchronizeVehicleStatus()`.
5. **Partially Implemented:** Auto-expiry runs only lazily on controller access; `receipt()` is JSON-only.
6. **Missing:** Scheduled command (`bookings:expire`) + expiry reminder notifications; dedicated printable `Bookings/Receipt.vue`; booking expiry extension; partial token refund/deduction option; additional advance payments.
7. **Incorrect Logic:** `showroomDetails()` omits `phone`, `email`, `address`.
8. **Needs Modification:** Register scheduler command; create `Bookings/Receipt.vue`; use unified Settings service.
9. **New Functionality:** Extend expiry date (with audit log), partial forfeiture on cancel, SMS/WhatsApp/email expiry reminder hook.
10. **Integration:** Locks `Vehicle` to `booked`; records `booking_token`/`booking_refund` in `Payment`; feeds `Sale` conversion and customer token credit.
11. **Implementation Approach:** Add `app/Console/Commands/ExpireDueBookingsCommand.php` scheduled every 5–15 min; build `Bookings/Receipt.vue`; add `extend()` action.
12. **Testing Requirements:** Double-booking race prevention, expiry releases vehicle, expired token refund vs retain, convert to sale credits token exactly once, cancelling converted sale handles token cleanly.

#### 4. Sale Management (`SaleController`, `SaleService`, `app/Models/Sale.php`, `Pages/Sales/Create.vue`)
1. **Purpose:** Complete vehicle sales to customers, apply discounts & booking tokens, track receivables, calculate per-vehicle profit, handle audited cancellations/refunds.
2. **Implemented:** `SAL-YYYYMMDD-NNNNNN`, booking conversion, discount validation, partial payments, cancellation with refund + vehicle restore (`SaleService::cancel`), profit calculation (purchase + vehicle expenses), password-gated receipt.
3. **Existing Workflow:** Select customer + vehicle (or convert booking) → frontend populates `sale_price` (`readonly`) from `vehicle.price_note` → submit → `store()` reads `vehicle.price_note` → marks vehicle `sold`.
4. **Working Correctly:** Locking, discount < sale price check, token credit validation, cancellation restores soft-deleted vehicle to `available`.
5. **Partially Implemented:** Receipt verification & showroom header.
6. **Missing:** Editable sale price (negotiation), tax/VAT/commission fields, installment/financing schedule, delivery note/gate pass, trade-in vehicle exchange.
7. **Incorrect Logic:** **CRITICAL:** Both `SaleController@store` (line 186) and `Sales/Create.vue` (line 79) read `$vehicle->price_note` (a free-text note field!) instead of `$vehicle->price` / submitted `sale_price`! `SaleController@receipt` uses `session()->pull()` causing 403 on page refresh. `SaleController@show` re-sorts all payments inside `->through()`.
8. **Needs Modification:** Use `$vehicle->price` as default and trust validated `$data['sale_price']` (with permission gate for selling below cost/asking price if desired); use time-limited session flag for receipt verification; compute running balance once outside `->through()`.
9. **New Functionality:** Negotiated price with approval log, tax/stamp duty fields, installment plan generator, delivery note / gate pass, trade-in link.
10. **Integration:** Consumes `Booking` token; sets `Vehicle.status = 'sold'`; creates `Payment` (`direction='in'`); feeds Customer Ledger, Vehicle Profit, Monthly P&L, Dashboard, Reports.
11. **Implementation Approach:** Fix `SaleController@store` + `Sales/Create.vue` immediately in Phase 1; extract shared receipt header helper; add `SaleInstallment` model in later phase.
12. **Testing Requirements:** Sale with non-numeric `price_note` (e.g. `"Negotiable"`) must succeed; sale with negotiated price; booking conversion token math; sale cancellation refunds both booking token and sale payments exactly once; receipt page refresh works cleanly.

#### 5. Parties — Customers & Suppliers (`PartyController`, `app/Models/Party.php`)
1. **Purpose:** Unified contact directory for customers and suppliers/sellers (supports dual-role parties).
2. **Implemented:** CNIC normalization & formatting (`XXXXX-XXXXXXX-X`), phone normalization & uniqueness, dual-role permission checks, purchase/sale history pagination on profile.
3. **Existing Workflow:** Manage customers/suppliers from `Parties/Index` with type filter; view profile at `Parties/Show`.
4. **Working Correctly:** Dual-role authorization checks, phone/CNIC validation.
5. **Partially Implemented:** Profile shows invoice totals, not a full chronological ledger statement.
6. **Missing:** Chronological **Customer Ledger** & **Seller Ledger** (debit/credit/running balance, payments, reversals, printable statement, date filter); deletion guard when linked to transactions; CNIC/document attachments; credit limit.
7. **Incorrect Logic:** **CRITICAL:** `PartyController@show` lines 67–75 calculate `$totalPayable` by summing only `payment_type = 'purchase' AND direction = 'out'`, **completely omitting `purchase_reversal` (`direction = 'in'`)**! Reversed supplier payments cause the header payable total to disagree with individual invoice due amounts.
8. **Needs Modification:** Fix `$totalPayable` calculation to match `Purchase::paidAmountInMinorUnits()` (`purchase` minus `purchase_reversal`); block deleting parties with purchases/sales/bookings/payments.
9. **New Functionality:** Printable/exportable Party Ledger statement, CNIC scan upload, credit limit warning, quick-collect / quick-pay button from party profile.
10. **Integration:** Referenced by `Purchase`, `Sale`, `Booking`, `Payment`, and Reports.
11. **Implementation Approach:** Create `PartyLedgerService` to generate consistent ledger statements & balances for both UI and reports.
12. **Testing Requirements:** Reverse a supplier payment and verify `totalPayable` increases accordingly; delete party with transactions must fail gracefully; dual-role party permission boundaries.

#### 6. Payments, Expenses, Reports, Users, Roles & Settings
- **Payments (`PaymentHistoryController`, `PaymentService`):** Solid polymorphic design with `lockForUpdate()`. Missing account linkage (`cash`/`bank`), cheque/PDC clearing status, standalone party payment vouchers, and booking payment adjustments.
- **Expenses (`ExpenseController`, `ExpenseCategoryController`):** Clean vehicle vs general separation with locked category type when in use. Needs optional `initial_payment` (to support credit/unpaid expenses), vendor `party_id`, void/reversal workflow, and printable expense voucher.
- **Reports (`ReportController`):** Rich 12-report catalog with CSV formula-injection guard (`csvSafe()`). Needs SQL-level aggregation/pagination, real Cash Book (opening + running balance by account), Aging Report (30/60/90 days), Booking Report, PDF export, and granular report permissions.
- **Users & Roles (`UserController`, `RoleController`, `Permissions`):** Fix fatal `$request` undefined bug in `UserController@edit`; fix `VEHICLE` permission aliasing bug; remove `Permission::firstOrCreate()` from GET request; enforce active user status check; fix `show()` authorization bugs across controllers.
- **Settings (Missing):** Create `settings` table, `SettingsController`, and Vue settings page so showroom name, logo, address, phone, email, tax number, currency, timezone, invoice prefixes, default booking expiry days, and invoice terms are managed dynamically instead of hardcoded or reading non-existent config keys.

---

## C. Complete Business Workflows

### C.1 Vehicle Purchase Flow (Target Production Standard)
```
Seller (Party: is_supplier)
  → Vehicle Registration (existing available vehicle OR inline quick-create)
  → Purchase Entry (editable negotiated purchase_price, date, invoice/notes, attachment)
  → Additional Purchase Charges (transport, brokerage, auction fee — itemized or lump sum)
  → Total Purchase Cost (= purchase_price + additional_charges)
  → Stock & Status Update (vehicle.purchase_price synced, status='available', VehicleStatusHistory logged)
  → Initial / Partial / Full Purchase Payment (linked to Cash/Bank Account)
  → Seller Ledger Updated (Credit Purchase Total, Debit Payments, Running Payable Balance)
  → Post-Purchase Vehicle Expenses (dent/paint, detailing, repair, tax → linked to vehicle_id)
  → True Landed Vehicle Cost (= Purchase Total + Vehicle Expenses)
  → Purchase Report, Stock Report & Cash/Bank Book Updated
```
- **Required Validations:** Active non-deleted vehicle; no existing non-cancelled purchase for same vehicle; no active booking/completed sale; `purchase_price > 0`; `initial_payment <= total_amount`; `payment_method` & `account_id` required when `initial_payment > 0`; unique chassis/engine/registration numbers.
- **Cancellation / Reversal Procedure:** Only allowed if vehicle has **no** active booking and **no** completed sale. Inside DB transaction: lock purchase & vehicle → refund/reverse any net supplier payments (`purchase_reversal`) → mark purchase `cancelled` with reason & user → log status/history → update seller ledger & cash/bank balance.

### C.2 Vehicle Booking Flow (Target Production Standard)
```
Available Vehicle
  → Customer Selection (Party: is_customer)
  → Booking Entry (booked_at, expires_at > booked_at, agreed_price snapshot, notes)
  → Advance / Token Payment (payment_method, account_id, reference)
  → Vehicle Status Update (available → booked, VehicleStatusHistory logged)
  → Printable Booking Receipt Generated
  → Optional: Extension / Additional Advance Payments
  → Resolution Path:
      (a) Convert to Sale → token automatically credited to Sale; booking status='converted'
      (b) Cancel → mandatory reason; refund full/partial token or retain forfeiture; vehicle → available
      (c) Auto-Expire (Scheduled Command) → vehicle → available; token_resolution='pending' → later refund or retain
```
- **Error Prevention:** `lockForUpdate()` on vehicle prevents two simultaneous bookings. Scheduled command guarantees expired vehicles return to `available` even when nobody visits the bookings page.

### C.3 Vehicle Sale Flow (Target Production Standard)
```
Available Vehicle (or Active Booking for same Customer & Vehicle)
  → Customer Selection (Party: is_customer)
  → Sale Entry (default sale_price from vehicle.price, editable negotiated price, discount, tax/fees)
  → Optional Booking Token Credit (auto-applied & locked)
  → Initial / Partial / Full Payment Entry (or Installment Schedule)
  → Outstanding Balance Calculated (= total_amount - booking_token - payments_in + refunds_out)
  → Vehicle Status Update (available/booked → sold, VehicleStatusHistory logged)
  → Customer Ledger Updated (Debit Sale Total, Credit Payments/Token, Running Receivable)
  → Per-Vehicle Profit/Loss Calculated (= Sale Net Total - [Purchase Total + Vehicle Expenses])
  → Printable Sale Invoice & Delivery Note / Gate Pass Generated
  → Sales Report, Profit Report, Dashboard & Cash/Bank Book Updated
```
- **Cancellation / Reversal Procedure:** Lock sale, vehicle, and converted bookings inside DB transaction → require cancellation reason & refund method/account → refund booking token(s) once → refund remaining sale payments once → mark sale `cancelled` → restore vehicle (if soft-deleted) & set `status='available'` → log history & audit entry.

### C.4 Expense & Payment Flow (Target Production Standard)
```
Expense Category (vehicle vs general — locked once used)
  → Expense Entry (date, amount, description, attachment, optional vendor party_id, required vehicle_id if type='vehicle')
  → Optional Initial Payment (0 = credit/unpaid, partial, or full) → linked to Cash/Bank Account
  → Subsequent Payments (if unpaid balance > 0)
  → If type='vehicle': automatically increases Vehicle Landed Cost & reduces Gross Profit
  → If type='general': reduces Monthly Net Profit (Gross Profit − General Expenses)
  → Payment Reversal: never delete payments; always insert counter-entry referencing reverses_payment_id with mandatory reason
```

### C.5 Cash & Bank Account Flow (Recommended New Workflow)
```
Account Setup (Cash Drawer, Bank Accounts with opening_balance)
  → Every Payment (in/out) selects account_id matching method
  → Inter-Account Transfer (e.g., Cash Deposit to Bank, ATM Withdrawal)
  → Cash Book Report (Opening Balance + Running Balance per account & date range)
  → Bank Reconciliation (mark bank/cheque payments cleared, handle bounced cheques)
```

---

## D. Missing Features & AI Recommendations

### Critical / Must Have
1. **Fix `SaleController@store` & `Sales/Create.vue` price source bug** (use `vehicle.price` + editable validated `sale_price`, never `price_note`).
2. **Fix `PurchaseController@store` & `Purchases/Create.vue` price handling** (allow entering/editing `purchase_price` directly).
3. **Fix `Permissions.php` Vehicle permission aliasing** (`'view vehicle'`, `'create vehicle'`, etc. distinct from `'vehicle model'`).
4. **Fix `UserController@edit` undefined `$request` crash** and `show()` authorization bugs across controllers.
5. **Remove/protect public `/clearCache` route** in `routes/web.php`.
6. **Fix `PartyController@show` supplier `totalPayable` reversal bug**.
7. **Showroom Settings Module** (`settings` table, logo, phone, email, address, currency, timezone, tax, invoice prefixes, default booking expiry, terms).
8. **Unique vehicle identifiers** (`chassis_number`, `engine_number`, `registration_number` nullable unique indexes).
9. **Deletion integrity guards** on Categories, Brands, Models, and Parties with linked records.
10. **Audit trail hardening** (`LogsActivity` on `Vehicle`, `Purchase`, `Sale`, `Booking`, `Payment`, `Expense`, `Party`; disable permanent clearing of audit logs).

### Important / Should Have
11. **Cash & Bank Accounts Module** (accounts, opening balance, transfers, real Cash Book with running balance, cheque/PDC tracking).
12. **Printable Customer & Seller Ledger Statements** (chronological debits/credits/running balance, PDF/CSV).
13. **Vehicle Documents Vault** (`vehicle_documents` table with document types, scans, expiry dates, handover checklist).
14. **Unified Vehicle Lifecycle Timeline** (`Vehicles/Show.vue` showing purchase, expenses, bookings, sale, payments, documents, status history, and P&L).
15. **Scheduled Booking Expiry Command** (`bookings:expire`) + expiry reminder notifications.
16. **Purchase Cancellation / Return & Expense Void/Credit Workflow** (support unpaid vendor expenses).
17. **Dedicated Printable Invoices & Vouchers** (Purchase Invoice, Booking Receipt, Delivery Note / Gate Pass, Expense Voucher).
18. **SQL-level Report Aggregation & Pagination + PDF Export + Aging Report** (30/60/90-day receivables/payables).
19. **SQL-level Dashboard Optimization + Charts & Alerts** (monthly trend charts, expiring bookings, overdue balances, pending documents).

### Optional / Future Enhancement
20. **Installment / Financing Plans Module** (down payment, tenure, EMI schedule, late-fee tracking, installment receipts).
21. **Trade-In / Vehicle Exchange Workflow** (accept customer's old vehicle as partial payment toward a new sale).
22. **Commission & Broker Tracking** (salesperson/agent commissions per purchase/sale, payable ledger).
23. **Showroom Workshop / Job Cards Module** (distinct from CMS `services` — internal prep/detailing & customer after-sales service orders).
24. **Customer Inquiries / Test Drive / Lead Pipeline** (connect public site contact form directly to showroom CRM leads).
25. **Multi-Branch / Multi-Showroom Support** (branch-level stock, cash drawers, and reporting).
26. **WhatsApp / SMS / Email Notifications** (automated receipts, booking expiry alerts, payment reminders).
27. **Complete REST API** (re-enable/implement `routes/api.php` Sanctum endpoints for future mobile app).

---

## E. Module Integration Analysis

| Flow / Integration Point | Current Status | Gap / Issue Found | Required Integration |
|---|---|---|---|
| **Vehicle → Purchase** | Partial | Vehicle must be created beforehand with `purchase_price` filled | Allow inline/optional vehicle creation & editable `purchase_price` synced back to `vehicles.purchase_price` |
| **Purchase → Vehicle Stock** | Working | Keeps `status='available'` and logs status history | Add purchase cancellation/return hook to guard against selling/booking returned stock |
| **Vehicle → Booking** | Working | Double-booking prevented via `lockForUpdate()` | Add scheduled expiry job & extension hook |
| **Booking → Sale** | Working | Token auto-credited & converted booking linked | Handle editable negotiated `sale_price` and ensure receipt shows clear token breakdown |
| **Vehicle → Sale** | **Broken** | Reads `vehicle.price_note` instead of `vehicle.price`/input | Default from `vehicle.price`, accept editable validated `sale_price` |
| **Payments → Party Ledger** | **Broken (Supplier)** | `PartyController@show` omits `purchase_reversal` | Shared `PartyLedgerService` used by Profile, Ledger Statement, Dashboard, and Reports |
| **Payments → Cash/Bank** | Missing | No `accounts` table; `cash_book` duplicates `payment_history` | Link every payment to `account_id`; update Cash Book & Bank Reconciliation |
| **Expenses → Vehicle P&L** | Working | `category.type='vehicle'` included in landed cost & gross profit | Add vendor `party_id`, credit expense support, and void/reversal handling |
| **Settings → Invoices/Receipts** | **Broken** | `config('showroom.*')` and `config('services.showroom.*')` do not exist | Single `Setting` service injected into all Inertia receipts, invoices, and PDFs |
| **Permissions → Vehicles** | **Broken** | Vehicle constants equal `'view vehicle model'` etc. | Distinct vehicle permissions across `Permissions.php`, middleware, sidebar, and seeders |
| **All Financial Models → Audit Log** | Partial | `Vehicle`, `Purchase`, `Sale`, `Booking`, `Payment`, `Expense`, `Party` lack `LogsActivity` | Attach `LogsActivity` to all financial & inventory models; protect logs from deletion |

---

## F. Technical and Database Audit

### F.1 Exact Files Requiring Modifications

| File | Exact Issue Found (Verified) | Recommended Fix |
|---|---|---|
| `routes/web.php` | Lines 20–26: public unauthenticated `/clearCache` route calling `Artisan::call(...)` | Remove in production or protect behind `auth` + superadmin middleware |
| `app/Support/Permissions.php` | Lines 46–50: `VIEW_VEHICLE`..`DELETE_VEHICLE` aliased to `'view vehicle model'`..`'delete vehicle model'` | Change to `'view vehicle'`, `'create vehicle'`, `'edit vehicle'`, `'show vehicle'`, `'delete vehicle'` + update seeders/DB |
| `app/Http/Controllers/UserController.php` | Line 92: `edit(string $id)` uses undefined `$request`; line 78: `show()` calls `edit()` requiring `EDIT_USER`; line 49: `min:6` password | Inject `Request $request` into `edit()`; create read-only `show()`; enforce `Password::defaults()` |
| `app/Http/Controllers/SaleController.php` | Lines 186–193: ignores `$data['sale_price']`, reads `$vehicle->price_note`; lines 320–335: re-sorts all payments inside `->through()`; line 526: `session()->pull()` breaks refresh; lines 360–362/496–498/548–550: reads non-existent `config('services.showroom.*')` | Use validated `$data['sale_price']` (default `vehicle.price`); compute running balance once outside map; use time-limited session key; use `Setting` service |
| `resources/js/Pages/Sales/Create.vue` | Lines 79–88 & 210: reads `vehicle.price_note`, locks `sale_price` `readonly` | Default from `vehicle.price`, make `sale_price` editable |
| `app/Http/Controllers/PurchaseController.php` | Lines 148–155: ignores `$data['purchase_price']`; lines 247–262: **N+1 query** inside `->through()`; lines 287–289/391–393: reads non-existent `config('showroom.*')` | Use validated `$data['purchase_price']` & sync `vehicle.purchase_price`; compute running balance once; use `Setting` service |
| `resources/js/Pages/Purchases/Create.vue` | Line 166: `purchase_price` is `readonly` | Make `purchase_price` editable |
| `app/Http/Controllers/PartyController.php` | Lines 67–75: `totalPayable` ignores `purchase_reversal` (`direction='in'`); `destroy()` lacks transaction guard | Include reversals in payable sum (or use `PartyLedgerService`); guard `destroy()` |
| `app/Http/Controllers/VehicleController.php` | Line 102: `show()` calls `edit()` requiring `EDIT_VEHICLE`; lines 257/330: manual `status` update allowed; no unique checks on chassis/engine/reg | Dedicated `Vehicles/Show.vue`; lock `status` to workflows; add unique validation rules |
| `app/Models/Vehicle.php` | Line 52: `$guarded = []`; `purchase_price` missing from `$casts`; no `LogsActivity` | Switch to explicit `$fillable`; cast `purchase_price => 'decimal:2'`; add `LogsActivity` |
| `app/Http/Controllers/DashboardController.php` | Lines 76–134: loads entire tables with `->get()->sum(...)`; inconsistent `OwnerScope` | Replace with SQL aggregates; apply consistent scoping |
| `resources/js/Pages/Dashboard.vue` | Lines 76–82: dead `blogs`/`contents.index` activity card | Remove dead section and add charts/alerts |
| `app/Http/Controllers/ReportController.php` | Lines 699–707: `cash_book` identical to `payment_history`; full table loads paginated in PHP memory | Real SQL-backed Cash Book with opening/running balance; SQL pagination/aggregation |
| `app/Http/Controllers/RoleController.php` | Line 234: `Permission::firstOrCreate()` inside GET request; line 81: `show()` calls `edit()` | Move seeding to database seeder; fix `show()` |
| `app/Http/Controllers/CategoryController.php` | `show()` calls `edit()`; `destroy()` lacks in-use guard | Fix `show()` & add in-use guard |
| `app/Http/Controllers/BrandController.php` | `show()` calls `edit()`; `destroy()` lacks in-use guard | Fix `show()` & add in-use guard |
| `app/Http/Controllers/VehicleModelController.php` | `show()` calls `edit()`; missing `whereNull('deleted_at')` on brand/category validation; lacks in-use guard | Fix `show()`, validation, & in-use guard |
| `app/Http/Controllers/ActivityLogController.php` | Lines 85–102: `destroy()` and `clearAll()` allow deleting audit trail | Restrict/remove permanent deletion for financial compliance |
| `config/showroom.php` | **Does not exist** (referenced by `PurchaseController`) | Replace with database-backed `settings` module + fallback config |

### F.2 Database Schema & Integrity Checklist (Verify Directly in `database/migrations/`)
- Add unique nullable indexes on `vehicles.chassis_number`, `vehicles.engine_number`, `vehicles.registration_number`.
- Verify composite indexes exist on `payments(payable_type, payable_id)`, `payments(paid_at)`, `payments(party_id)`, `payments(vehicle_id)`, `sales(status, sold_at)`, `purchases(purchased_at)`, `expenses(expense_at)`, `bookings(status, expires_at)`, `vehicle_status_histories(vehicle_id, changed_at)`.
- New tables required for mature showroom system:
  - `settings` (`key`, `value`, `group`, `type`)
  - `accounts` (`name`, `type` [`cash`/`bank`], `bank_name`, `account_number`, `opening_balance`, `is_active`)
  - `account_transfers` (`from_account_id`, `to_account_id`, `amount`, `transferred_at`, `reference`, `notes`, `created_by`)
  - `vehicle_documents` (`vehicle_id`, `document_type`, `document_number`, `status`, `issued_at`, `expires_at`, `handed_over_at`, `file_path`, `notes`, `uploaded_by`)
  - Optional: `sale_installments`, `commissions`, `trade_ins`, `workshop_jobs`, `inquiries`
- New columns recommended:
  - `payments.account_id` (nullable FK to `accounts`), `payments.clearance_status` (`cleared`/`pending`/`bounced` for cheques)
  - `expenses.party_id` (nullable FK to `parties` for vendor/mechanic)
  - `purchases.status` (`completed`/`cancelled`), `cancelled_at`, `cancelled_by`, `cancellation_reason`
  - `sales.tax_amount`, `sales.broker_fee` (optional)

---

## G. Implementation Roadmap (7 Phases)

### Phase 1: Critical Bugs, Security & Incorrect Workflows
- **Tasks:**
  1. Remove/protect `/clearCache` route in `routes/web.php`.
  2. Fix `UserController@edit(Request $request, string $id)` crash and `show()` permission bugs across `Vehicle`, `Category`, `Brand`, `VehicleModel`, `User`, `Role`, `Service`.
  3. Fix `Permissions.php` vehicle permissions + create migration/seeder for distinct vehicle permissions.
  4. Fix `SaleController@store` & `Sales/Create.vue` to use `vehicle.price` + editable validated `sale_price` (stop reading `price_note`).
  5. Fix `PurchaseController@store` & `Purchases/Create.vue` to accept editable `purchase_price` and sync to vehicle.
  6. Fix `PartyController@show` supplier `totalPayable` to include `purchase_reversal`.
  7. Fix `SaleController@receipt` `session()->pull()` refresh 403 bug.
- **Files:** `routes/web.php`, `app/Support/Permissions.php`, `UserController.php`, `SaleController.php`, `Sales/Create.vue`, `PurchaseController.php`, `Purchases/Create.vue`, `PartyController.php`, `VehicleController.php`, `CategoryController.php`, `BrandController.php`, `VehicleModelController.php`, `RoleController.php`, `ServiceController.php`.
- **Dependencies:** None (must be done first).
- **Expected Outcome:** Zero runtime crashes, accurate sale/purchase/payable math, secure permissions, no public cache-clear endpoint.
- **Testing:** Feature tests for user edit, view-only `show()`, vehicle vs model permission isolation, sale with non-numeric `price_note`, supplier payable after reversal.

### Phase 2: Core Showroom, Settings & Vehicle Management
- **Tasks:**
  1. Build database-backed **Settings Module** (`settings` table, `SettingsController`, Vue page, shared helper/config).
  2. Harden `Vehicle` model (`$fillable`, cast `purchase_price`, add `LogsActivity`).
  3. Add unique nullable indexes on `chassis_number`, `engine_number`, `registration_number`.
  4. Lock `vehicle.status` against manual overrides bypassing workflows.
  5. Add deletion guards on Categories, Brands, Models, Parties.
  6. Build **Vehicle Documents Vault** (`vehicle_documents`) & unified **`Vehicles/Show.vue`** lifecycle timeline.
- **Dependencies:** Phase 1.
- **Expected Outcome:** Single source of truth for showroom branding/defaults, tamper-proof vehicle statuses, full document tracking, complete vehicle profile.
- **Testing:** Duplicate chassis/engine rejected, cannot delete referenced brand/category/party, document upload/download authorization, settings reflected on receipts.

### Phase 3: Purchase, Inventory, Booking & Sale Integration
- **Tasks:**
  1. Add inline vehicle quick-create option from Purchase screen.
  2. Add `PurchaseService::cancel()` (reversal when vehicle not booked/sold).
  3. Add scheduled Artisan command `bookings:expire` + expiry notifications + booking extension.
  4. Add partial token forfeiture option on booking cancel & additional advance payment support.
  5. Move `RoleController` permission creation out of GET into database seeder.
- **Dependencies:** Phase 2.
- **Expected Outcome:** Seamless end-to-end Purchase → Stock → Booking → Sale flow with automatic expiry and safe reversals.
- **Testing:** Purchase cancellation, scheduled booking expiry, booking extension, full conversion & cancellation reversal tests.

### Phase 4: Payments, Ledgers, Expenses & Cash/Bank Management
- **Tasks:**
  1. Create `accounts` (`cash`/`bank`) and `account_transfers` tables + UI.
  2. Link `payments.account_id` and add cheque/PDC clearing status (`pending`/`cleared`/`bounced`).
  3. Build `PartyLedgerService` + printable **Customer Ledger** & **Seller Ledger** statements.
  4. Enhance **Expenses**: optional `initial_payment` (credit expenses), vendor `party_id`, expense void/reversal.
  5. Add standalone payment receipt/voucher entry for settling party balances.
- **Dependencies:** Phase 1, Phase 2.
- **Expected Outcome:** Complete double-sided cash/bank accountability and audit-ready party ledgers.
- **Testing:** Inter-account transfer balance conservation, bounced cheque reversal, party ledger running balance matches individual invoices, unpaid expense tracking.

### Phase 5: Reports, Invoices & Printing
- **Tasks:**
  1. Refactor `PurchaseController@show` & `SaleController@show` running-balance N+1 loops.
  2. Refactor `ReportController` to use SQL aggregation/pagination instead of full-table memory loads.
  3. Build true **Cash Book Report** with opening & running balances per account.
  4. Add **Aging Report** (30/60/90 days), **Booking Summary Report**, and **PDF Export**.
  5. Split `VIEW_FINANCIAL_REPORT` into granular report permissions if needed by client.
  6. Build unified printable templates powered by Settings: **Purchase Invoice**, **Booking Receipt**, **Sale Invoice**, **Delivery Note / Gate Pass**, **Payment/Expense Voucher**, **Party Ledger Statement**.
- **Dependencies:** Phase 2, Phase 4.
- **Expected Outcome:** Fast, accurate, client-ready printed documents and financial reports.
- **Testing:** Verify Cash Book opening + in − out = closing balance; report totals match ledger & dashboard; PDF/print layout checks (A4 & thermal where needed).

### Phase 6: Dashboard & Advanced Showroom Functionality
- **Tasks:**
  1. Optimize `DashboardController` with SQL aggregates & consistent `OwnerScope`.
  2. Remove dead `blogs`/`contents.index` card from `Dashboard.vue`.
  3. Add monthly Purchase/Sale/Profit charts, expiring booking alerts, overdue receivable/payable cards, pending document alerts.
  4. Prioritize optional modules with client: Installment Plans, Trade-In/Exchange, Commission Tracking, Workshop Job Cards, CRM Inquiries.
- **Dependencies:** Phase 4, Phase 5.
- **Expected Outcome:** Executive-level dashboard with real-time operational visibility.
- **Testing:** Verify dashboard KPIs equal report totals for the same month; permission-gated widget visibility; responsive layout checks.

### Phase 7: Security, Performance & Final End-to-End Testing
- **Tasks:**
  1. Attach `LogsActivity` to `Vehicle`, `Purchase`, `Sale`, `Booking`, `Payment`, `Expense`, `Party`.
  2. Restrict/remove permanent deletion in `ActivityLogController`.
  3. Enforce `status_checking === 'active'` middleware on authenticated sessions (block deactivated users).
  4. Strengthen password validation rules (`Password::defaults()`).
  5. Review database indexes via `EXPLAIN` on large datasets; enable query logging in staging to catch remaining N+1s.
  6. Execute full End-to-End QA checklist below before production deployment.
- **Dependencies:** Phases 1–6.
- **Expected Outcome:** Production-hardened, audited, fast, client-ready Vehicle Showroom Management System.
- **Testing:** Automated PHPUnit/Pest feature tests + manual UAT + security regression pass.

---

## H. Complete Testing Checklist

### H.1 Module-Wise Tests
- [ ] **Auth & Users:** Login, logout, OAuth, edit user without `$request` error, deactivated user blocked, view-only user accesses `show()` without 403.
- [ ] **Roles & Permissions:** Vehicle permissions isolated from Vehicle Model permissions; superadmin cannot be deleted/assigned; GET role form does not mutate DB.
- [ ] **Categories / Brands / Models:** Create/edit/soft-delete; cannot delete when linked to active vehicles; model validates active non-deleted brand & category.
- [ ] **Vehicles:** Duplicate chassis/engine/reg rejected; car vs bike field toggling; media & inspection PDF upload; cannot manually flip status to `sold`/`booked`.
- [ ] **Purchases:** Editable `purchase_price`; additional charges; initial/partial payment; overpayment blocked; attachment download protected; N+1 check on `show`.
- [ ] **Bookings:** Concurrent booking blocked; expiry releases vehicle automatically via scheduler; cancel refunds token; expired token refund vs retain; printable receipt.
- [ ] **Sales:** Sale succeeds when `price_note` is text (e.g., `"Negotiable"`); editable `sale_price` respected; booking conversion credits token once; receipt refresh works; cancellation refunds & restores vehicle.
- [ ] **Parties:** Phone/CNIC normalization & uniqueness; cannot delete party with transactions; dual-role permission check.
- [ ] **Expenses:** Vehicle expense requires `vehicle_id`; general expense forbids `vehicle_id`; category type locked once used; credit/partial expense supported.
- [ ] **Payments:** Reversals never mutate/delete original rows; reversal cannot exceed remaining reversible amount; cheque clearing status transitions.
- [ ] **Settings:** Logo/name/phone/email/address/tax/prefixes update reflected across all invoices & receipts.

### H.2 Integration & Financial Reconciliation Tests
- [ ] **Supplier Payable Consistency:** `PartyController@show` `totalPayable` == Sum of `Purchase.due_amount` == Supplier Payables Report == Dashboard `total_payable` (including after a `purchase_reversal`).
- [ ] **Customer Receivable Consistency:** `PartyController@show` `totalReceivable` == Sum of `Sale.due_amount` == Customer Receivables Report == Dashboard `total_receivable` (including after `booking_token` conversion, `sale_reversal`, and `sale_refund`).
- [ ] **Vehicle Profit Consistency:** `Sale.total_amount - (Purchase.total_amount + Vehicle Expenses)` matches identically on `Sales/Show`, `vehicle_profit` Report, `monthly_pl` Report, and `Dashboard`.
- [ ] **Net Profit Consistency:** `Gross Profit - General Expenses` matches across `Dashboard`, `monthly_pl`, and `monthly_summary`.
- [ ] **Cash & Bank Reconciliation:** Opening Balance + Money In − Money Out (by account & date range) == Closing Balance on Cash Book & account dashboard.
- [ ] **Cancellation Integrity:** Cancelling a booking-converted sale refunds booking token and sale payments **exactly once**, restores vehicle to `available`, and excludes sale from profit/revenue reports.
- [ ] **Public Security:** `/clearCache` is inaccessible to unauthenticated users; private attachments cannot be downloaded without auth + permission; CSV exports neutralize formula characters (`=`, `+`, `-`, `@`).

### H.3 End-to-End Business Scenario Test
1. Configure showroom Settings (name, logo, phone, address, tax, currency).
2. Create Cash & Bank Accounts with opening balances.
3. Add Supplier, Customer, Category, Brand, Model.
4. Register Vehicle → Record Purchase with additional charges + partial cash payment → verify Seller Payable & Cash balance.
5. Add Vehicle Expense (repair/detailing) paid from Bank → verify Vehicle Landed Cost increased & Bank balance decreased.
6. Upload Vehicle Documents (Smart Card, Excise File, Inspection PDF).
7. Create Booking with Token Payment → verify vehicle status is `booked` and Booking Receipt prints.
8. Convert Booking to Sale with negotiated price + discount + partial bank payment → verify token credit, vehicle status `sold`, Customer Receivable, and exact Per-Vehicle Gross Profit.
9. Record remaining customer payment → verify Receivable = 0.00.
10. Reverse a test payment → verify original payment remains immutable, reversal counter-entry created, Party Ledger & Reports adjust accurately.
11. Verify Monthly P&L, Stock Report, Aging Report, Cash Book, CSV export, and Dashboard totals match to the exact paisa/cent.
