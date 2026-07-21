# AgainPOS – Project Architecture Report

**Generated:** For designing the next module. No code was modified.

---

## 1. Project Structure Overview

- **Base:** Laravel application (UltimatePOS fork) branded as **AgainPOS**.
- **Root:** `/againposdemo` (XAMPP htdocs).
- **Key top-level dirs:** `app/`, `config/`, `database/`, `resources/views/`, `routes/`, `Modules/`, `public/`, `lang/`, `docs/`.

---

## 2. Main vs Custom Modules

### 2.1 Core (app/) – Not in `Modules/`

All core features live in `app/`: controllers, models, middleware, utils, events, listeners. No separate “core” package.

### 2.2 Package / Module System

- **Module discovery:** `nwidart/laravel-modules` (via `Module` facade).
- **Module list:** `ModuleUtil::getModuleData()` / `Module::toCollection()`; enabled modules stored in `business.enabled_modules` (session) and in `business` table.
- **Custom (in-project) modules:** Only **Superadmin** under `Modules/Superadmin/` (subscriptions, packages, coupons, communicator, business management, frontend pages).
- **Custom “feature” modules (not in `Modules/`):** Implemented as **enabled_modules** flags and code in `app/`:
  - **Staff** (`staff_management`)
  - **Payroll** (`payroll_management`)
  - **Investor** (`investor_management`)
  - **Asset** (`asset_management`)
  - **Cash Book** (`cash_book`)
  - **Account** (`account`) – “Payment Accounts” in UI

---

## 3. Important Folders

| Folder | Purpose |
|--------|--------|
| **app/Http/Controllers** | All web controllers (Report, Account, Sell, Purchase, Staff, Payroll, Investor, Asset, CashBook, etc.). No subfolder for “modules”; Restaurant has `Restaurant/` subfolder. |
| **app/Models** | Models live in `app/` root (e.g. `app/Staff.php`, `app/CashBook.php`), not in `app/Models`. |
| **resources/views** | Blade views: `layouts/`, `report/`, `auth/`, `contact/`, `account/`, `staff/`, `payroll/`, `investor/`, `asset/`, `cashbook/`, `sale_pos/`, `sell/`, `purchase/`, etc. |
| **database/migrations** | Laravel migrations; includes custom tables with prefix `as_` and asset table `ga_assets` → `asset_management`. |
| **routes/web.php** | Main web routes (auth, home, resources, report routes, account routes, module routes). |

---

## 4. Custom Tables with Prefix `as_`

All custom “Again”/custom-module tables use the **`as_`** prefix:

| Table | Purpose |
|-------|--------|
| **as_staff** | Staff members (business_id, name, contact, salary, etc.). |
| **as_staff_transactions** | Staff-related transactions (e.g. advances); FK to `as_staff`. |
| **as_investors** | Investors; FK to business. |
| **as_investor_transactions** | Investor transactions (capital in/out); FK to `as_investors`. |
| **as_payroll** | Payroll records (e.g. per staff per month); FK to `as_staff`. |
| **as_payroll_payments** | Payroll payment lines; FK to `as_payroll`. |
| **as_cash_book** | Cash book entries (income/expense, category, reference_type/id, amount, note). |
| **as_cash_opening_balance** | Opening balance records for cash book (e.g. per date/location). |

**Note:** Asset table was created as **ga_assets**, then renamed to **asset_management** (no `as_` prefix).

---

## 5. Modules: Staff, Payroll, Investor, Asset, Cash Book, Payment Accounts

| Module | Enabled flag | Controller | Model(s) | Tables | Sidebar (order) |
|--------|----------------|------------|----------|--------|------------------|
| **Staff** | `staff_management` | `StaffController` | `Staff`, `StaffTransaction` | `as_staff`, `as_staff_transactions` | Single item “Staff” (46) |
| **Payroll** | `payroll_management` | `PayrollController` | `Payroll`, `PayrollPayment` | `as_payroll`, `as_payroll_payments` | Single item “Payroll” (47) |
| **Investor** | `investor_management` | `InvestorController` | `Investor`, `InvestorTransaction` | `as_investors`, `as_investor_transactions` | Single item “Investor” (45) |
| **Asset** | `asset_management` | `AssetController` | `Asset` (table: `asset_management`) | `asset_management` (from `ga_assets`) | Single item “Asset Management” (44) |
| **Cash Book** | `cash_book` | `CashBookController` | `CashBook`, `CashOpeningBalance` | `as_cash_book`, `as_cash_opening_balance` | Single item “Cash Book” (48) |
| **Payment Accounts** | Part of **account** | `AccountController` (list/reports under “Payment Accounts”) | `Account`, `AccountType`; `PaymentAccount` (helper) | `accounts`, `account_types`; no dedicated `payment_accounts` table | Dropdown “Payment Accounts” (50): List accounts, Balance sheet, Trial balance, Cash flow, Payment account report |

**PaymentAccount** model exists in `app/PaymentAccount.php` (helper for account type labels: cash, card, cheque, etc.). The actual CRUD for “accounts” used as payment accounts is **AccountController** and **accounts** table.

---

## 6. Payment Accounts – Controller & Routes

- **Route (resource):** `Route::resource('payment-account', 'PaymentAccountController');` exists in `routes/web.php` (line ~137). There is **no** `PaymentAccountController` class under `app/Http/Controllers/`. So the `payment-account` resource routes are **likely unused or broken**; the real UI uses the **Account** module.
- **Actual “Payment Accounts” UI:** Under **Accounts** dropdown (menu label “Payment Accounts”):
  - **List accounts:** `AccountController@index` → `account/account` (prefix `account`, resource `account`).
  - **Balance sheet / Trial balance / Cash flow / Payment account report:** `AccountReportsController` (balanceSheet, trialBalance, cashFlow, paymentAccountReport) under `account/` prefix.
- **Conclusion:** Payment Accounts are implemented via **Account** module (`AccountController`, `AccountReportsController`); there is **no** dedicated Payment Accounts controller. The resource `payment-account` → `PaymentAccountController` is a dead/legacy route unless the controller is added elsewhere (e.g. in a package).

---

## 7. Sidebar Menu Structure

Menu is built in **`app/Http/Middleware/AdminSidebarMenu.php`** using the `Menu::create('admin-sidebar-menu', ...)` API. Order values control sequence.

| Order | Menu item | Type | Permission / Condition |
|-------|-----------|------|-------------------------|
| 5 | Home | URL | — |
| 10 | User management | Dropdown | user.view / user.create / roles.view |
| 15 | Contacts | Dropdown | supplier/customer view/create, customer groups, import, map |
| 20 | Products | Dropdown | product, brand, unit, category, variations, labels, price group, warranties |
| 25 | Purchases | Dropdown | purchase + requisition/order (if enabled) |
| 30 | Sale | Dropdown | sell, POS, drafts, quotations, returns, shipping, discount, subscriptions, import sales |
| 35 | Stock transfers | Dropdown | stock_transfer (if module enabled) |
| 40 | Stock adjustment | Dropdown | stock_adjustment (if enabled) |
| 44 | **Asset Management** | Single URL | `asset_management` + `asset.view` |
| 45 | **Investor** | Single URL | `investor_management` + `investor.view` |
| 46 | **Staff** | Single URL | `staff_management` + `staff.view` |
| 47 | **Payroll** | Single URL | `payroll_management` + `payroll.view` |
| 48 | **Cash Book** | Single URL | `cash_book` + `cashbook.view` |
| 45 (duplicate order) | Expenses | Dropdown | expenses module + expense permissions |
| 50 | **Payment Accounts** | Dropdown | `account` module + `account.access`: List accounts, Balance sheet, Trial balance, Cash flow, Payment account report |
| 55 | Reports | Dropdown | Various report permissions (see §8) |
| 60 | Backup | URL | backup |
| 60 | Modules | URL | manage_modules |
| 65 | Bookings | URL | booking module |
| 70 | Kitchen | URL | kitchen module |
| 75 | Service Staff (Orders) | URL | service_staff module |
| 80 | Notification templates | URL | send_notifications |
| 85 | Settings | Dropdown | business_settings, invoice, barcode, printers, tax, tables, modifiers, types_of_service |

Modules can inject items via **`ModuleUtil::getModuleData('modifyAdminMenu')`** at the end of the menu build.

---

## 8. Report-Related Controllers

- **Primary:** **`App\Http\Controllers\ReportController`** – all standard reports (profit/loss, purchase/sell, stock, tax, expense, register, sales rep, etc.).
- **Secondary:** **`App\Http\Controllers\AccountReportsController`** – account-specific reports: balance sheet, trial balance, **payment account report**, link account; used under the “Payment Accounts” (account) menu.

**ReportController** is the single place for:
- Profit/Loss, Purchase & Sell, Tax, Contacts/Customer group
- Stock report, Stock expiry, Lot report, Stock adjustment
- Trending products, Items report, Product purchase/sell reports
- Purchase/Sell payment reports, Expense report, Register report
- Sales representative, Table report, Service staff report
- Activity log, GST reports, Report 606/607 (if enabled), getProfit, getStockValue, productStockDetails, adjustProductStock, etc.

---

## 9. How Other Reports Are Implemented

Pattern is consistent across reports:

1. **Permission check** at the start of the method (e.g. `profit_loss_report.view`, `stock_report.view`, `expense_report.view`).
2. **Business scoping:** `$business_id = $request->session()->get('user.business_id');` (and often `permitted_locations()`).
3. **Two entry points:**
   - **Initial load:** Return a **Blade view** with filters (date range, location, category, etc.) and optional dropdowns (e.g. `BusinessLocation::forDropdown()`). View lives under `resources/views/report/` (e.g. `profit_loss.blade.php`, `expense_report.blade.php`, `stock_report.blade.php`).
   - **AJAX / filter submit:** Same method, `if ($request->ajax())` branch returns **JSON** or **HTML partial** (e.g. `report.partials.profit_loss_details`). Data is computed using **TransactionUtil**, **ProductUtil**, or direct Eloquent/DB queries.
4. **Utils:** Heavy use of **TransactionUtil** (e.g. `getProfitLossDetails`, `getPurchaseTotals`, `getSellTotals`, `getExpenseReport`, `getOpeningClosingStock`) and **ProductUtil** (e.g. `getProductStockDetails`). Reports rarely contain raw SQL in the controller; logic is in utils or model scopes.
5. **Charts:** Some reports (e.g. expense) use **CommonChart** and pass `$chart` to the view.
6. **DataTables:** Many report views use DataTables; the controller returns data in the format expected by DataTables (e.g. in stock report, product sell report).
7. **Routes:** Report routes are under `/reports/...` and point to `ReportController` (e.g. `Route::get('/reports/profit-loss', [ReportController::class, 'getProfitLoss'])`). Account reports under `account/` use `AccountReportsController`.

**Example – Profit/Loss:**  
`getProfitLoss()`: permission → if AJAX, get dates/location, call `TransactionUtil::getProfitLossDetails()`, return `report.partials.profit_loss_details`; else return `report.profit_loss` with `business_locations`.

**Example – Expense report:**  
`getExpenseReport()`: permission → business_id, filters (category, location, date_range) → `TransactionUtil::getExpenseReport()` → build chart (CommonChart), return view `report.expense_report` with expenses, categories, chart.

**Example – Stock report:**  
`getStockReport()`: permission → selling price groups, manufacturing flag; if AJAX, filters (location, category, etc.) → `ProductUtil::getProductStockDetails()` → return data/partial for DataTables or “view product”; else return `report.stock_report` view.

---

## 10. Architecture Summary

### 10.1 Controllers

- **Location:** `app/Http/Controllers/`.
- **Notable:** ReportController, AccountController, AccountReportsController, SellController, SellPosController, PurchaseController, ContactController, ExpenseController, HomeController, BusinessController, UserController, RoleController, StaffController, PayrollController, InvestorController, AssetController, CashBookController, AccountTypeController, etc. Restaurant: `Restaurant\*Controller`.
- **Pattern:** Permission checks, session business_id, permitted_locations; use of Util classes (TransactionUtil, ProductUtil, BusinessUtil, ModuleUtil). No dedicated PaymentAccountController.

### 10.2 Models

- **Location:** `app/` (root): e.g. Staff, StaffTransaction, Payroll, PayrollPayment, Investor, InvestorTransaction, Asset, CashBook, CashOpeningBalance, Account, AccountType, AccountTransaction, PaymentAccount, Transaction, Contact, Product, Business, BusinessLocation, User, etc.
- **Tables:** Custom features use `as_*` tables; Asset uses `asset_management`; core uses `transactions`, `contacts`, `accounts`, `business`, `users`, etc.

### 10.3 Database Tables

- **Core:** transactions, transaction_payments, contacts, products, business, business_locations, users, roles, permissions, accounts, account_types, account_transactions, expense_categories, etc.
- **Custom (as_):** as_staff, as_staff_transactions, as_investors, as_investor_transactions, as_payroll, as_payroll_payments, as_cash_book, as_cash_opening_balance.
- **Asset:** asset_management (renamed from ga_assets).
- **No** `payment_accounts` table; “payment accounts” in UI = accounts + account_types + default_payment_accounts JSON on business_locations.

### 10.4 Views

- **Layouts:** `resources/views/layouts/` (partials: sidebar, header, footer, logo, home_header, etc.).
- **Reports:** `resources/views/report/` (profit_loss, purchase_sell, stock_report, expense_report, etc.) and `report/partials/` for AJAX partials.
- **Account:** `resources/views/account/`, `account_reports/`.
- **Feature views:** `staff/`, `payroll/`, `investor/`, `asset/`, `cashbook/` (index, create, edit, modals).
- **Auth:** `auth/`, `layouts/auth2.blade.php`, `layouts/partials/header-auth.blade.php`.
- **Sale/POS:** `sell/`, `sale_pos/`, `transaction_payment/`.

### 10.5 Routes

- **File:** `routes/web.php` (+ `install_r.php` when present).
- **Groups:** setData → auth → SetSessionData, language, timezone, AdminSidebarMenu, CheckUserLogin.
- **Notable:** resource routes for payment-account (no controller), account/account (AccountController), staff, payroll, investors, assets, cashbook; report routes under `/reports/...`; account reports under `account/` prefix (balance-sheet, trial-balance, payment-account-report, cash-flow).

### 10.6 Menu System

- **Implementation:** `AdminSidebarMenu` middleware; builds `admin-sidebar-menu` with dropdowns and single links; order by `->order(n)`; permission and `enabled_modules` checks.
- **Module hook:** `ModuleUtil::getModuleData('modifyAdminMenu')` for modules to add items.
- **Enabled modules (relevant):** asset_management, investor_management, staff_management, payroll_management, cash_book, account (plus purchases, add_sale, pos_sale, expenses, stock_transfers, stock_adjustment, tables, modifiers, service_staff, booking, kitchen, subscription, types_of_service).

---

## 11. Design Notes for the Next Module

- Use **`as_`** prefix for new custom tables if they belong to the same “Again” feature set.
- Register the feature in **`ModuleUtil`** (e.g. in the list that returns `enabled_modules` names/labels) and add a **permission** (e.g. `module_name.view`); add permissions in a migration and in **role edit** view.
- Add **sidebar entry** in `AdminSidebarMenu.php` with the same pattern (single URL or dropdown, permission check, `in_array(module_key, $enabled_modules)`).
- **Reports:** Add a method in **ReportController** (or a dedicated report controller), permission check, business_id + permitted_locations, Util or Eloquent for data, main view + AJAX partial under `resources/views/report/`, and a route under `/reports/...`. Optionally add a link in the Reports dropdown in the sidebar.
- **Payment Accounts:** The app already has “Payment Accounts” as the Account module (AccountController + AccountReportsController). Any new “Payment Accounts” module should either replace this or integrate with it; the existing `Route::resource('payment-account', 'PaymentAccountController')` has no controller and can be removed or pointed to a new controller.

---

*End of Project Architecture Report*
