# AgainPOS – Module Analysis

## 1. Contacts Module → Entity Structure

### Overview
Contacts are **single entity** (customers/suppliers/both) stored in one table `contacts`, differentiated by `type`. No separate customer/supplier tables.

### Database
- **Table:** `contacts`
- **Key columns:**
  - `business_id` (FK → business)
  - `type` → `customer` | `supplier` | `both`
  - `contact_type` (optional sub-type)
  - Identity: `name`, `prefix`, `first_name`, `middle_name`, `last_name`, `contact_id` (display ID), `email`
  - Address: `address_line_1`, `address_line_2`, `city`, `state`, `country`, `zip_code`, `landmark`
  - Contact: `mobile`, `landline`, `alternate_number`
  - Business: `supplier_business_name`, `tax_number`
  - Terms: `pay_term_number`, `pay_term_type` (days/months), `credit_limit`
  - Status: `contact_status` (e.g. active), `balance`, reward points (`total_rp`, `total_rp_used`, `total_rp_expired`)
  - `created_by` (FK → users), `is_default`, `softDeletes`, timestamps
- **Pivot:** `user_contact_access` (user_id, contact_id) – which users can access which contacts (for “view own” / selected contacts).

### Model: `App\Contact`
- **Traits:** `Notifiable`, `SoftDeletes`
- **Relations:** `business()`, `documentsAndnote()` (morphMany), `userHavingAccess()` (belongsToMany via `user_contact_access`)
- **Scopes:**
  - `scopeActive()` – contact_status = active
  - `scopeOnlySuppliers()` – type in (supplier, both) + permission (supplier.view / supplier.view_own) + filter by created_by or user_contact_access
  - `scopeOnlyCustomers()` – type in (customer, both) + same idea for customer permissions
  - `scopeOnlyOwnContact()` – filter by created_by or user_contact_access
- **Helpers:** e.g. `contactDropdown()`, address array builder, etc.

### Controller: `ContactController`
- **index()** – by `type` (supplier/customer) delegates to `indexSupplier()` / `indexCustomer()`; DataTables, filters.
- **CRUD:** `create`, `store`, `edit`, `update`, `destroy`
- **Extra:** import/export, ledger, map, payments, statements, API for dropdowns.
- **Permissions:** `supplier.view` / `supplier.view_own` / `supplier.create` / etc.; `customer.*` same pattern.

### Summary (Contacts)
- Single **entity table** `contacts` with `type` (customer/supplier/both).
- Access control via **permissions** (view/view_own) and **user_contact_access** for “own/assigned” contacts.
- Business-scoped; soft deletes; optional reward points and balance on same entity.

---

## 2. Expenses Module → Transaction System

### Overview
Expenses are **not** a separate table. They are a **transaction type** in the shared `transactions` table (`type = 'expense'` or `'expense_refund'`). Same pipeline as purchase/sell: one transaction, payment lines, ref no, location, etc.

### Database
- **Main table:** `transactions`
  - **type** (enum/string): includes `'expense'`, `'expense_refund'` (and purchase, sell, stock_adjustment, sell_return, etc.)
  - **status:** received, pending, ordered, draft, final, in_transit, completed
  - **payment_status:** paid, due, partial
  - Common: `business_id`, `location_id`, `contact_id`, `ref_no`, `transaction_date`, `total_before_tax`, `tax_id`, `tax_amount`, `discount_*`, `final_total`, `additional_notes`, `created_by`, `document`, etc.
  - **Expense-specific columns on same table:**
    - `expense_category_id` (FK → expense_categories)
    - `expense_sub_category_id` (optional)
    - `expense_for` (FK → users) – “expense for” which user
- **Related:**
  - `expense_categories` – id, business_id, name, code (and later parent_id for sub-categories)
  - `transaction_payments` – payment lines for any transaction (expense included)
  - `account_transactions` – for double-entry (expense = debit, expense_refund = credit)
  - `cash_register_transactions` – for cash payments linked to transaction

### Model: `App\Transaction`
- Single model for all transaction types.
- **Relations:** `location()`, `business()`, `contact()`, `payment_lines()`, `tax()`, `transaction_for()` (User for expense_for), `cash_register_payments()`, etc.
- **Types (comment in model):** purchase, sell, expense, stock_adjustment, sell_transfer, purchase_transfer, opening_stock, sell_return, opening_balance, purchase_return, payroll, **expense_refund**, sales_order, purchase_order.

### Expense business logic: `TransactionUtil`
- **createExpense($request, $business_id, $user_id)**  
  - Fills `transaction_data` from request (ref_no, transaction_date, location_id, final_total, expense_for, additional_notes, expense_category_id, tax_id, contact_id, expense_sub_category_id, is_recurring, etc.).
  - Sets `type` = expense or expense_refund, `status` = final, `payment_status` = due.
  - Generates ref_no if empty, uploads document, creates **Transaction**, then **createOrUpdatePaymentLines** and **updatePaymentStatus**.
- **updateExpense($request, $id, $business_id)**  
  - Updates same transaction and payment lines/status.

### Controller: `ExpenseController`
- **index()** – list; when ajax: query `Transaction` with `type in ('expense','expense_refund')`, joins expense_categories, business_locations, users (expense_for, created_by), contacts, transaction_payments; DataTables with filters (location, expense_for, created_by, category, date, payment_status).
- **create()** / **store()** – form then `TransactionUtil::createExpense()`; store can add payment lines (e.g. cash register).
- **edit()** / **update()** – `TransactionUtil::updateExpense()`.
- **destroy()** – delete transaction; also cash_register_payments, account_transactions.
- **Permissions:** `all_expense.access` / `view_own_expense`, `expense.add`, `expense.edit`, `expense.delete`.

### Summary (Expenses)
- **Transaction system:** one `transactions` table; expense = rows with `type` = expense/expense_refund.
- **Categories:** `expense_categories` (and sub-category) linked by `expense_category_id` / `expense_sub_category_id`.
- **Payments:** same `transaction_payments` and payment flow as purchase/sell; payment status and cash register integrated.
- **Accounting:** `account_transactions` map expense → debit, expense_refund → credit.
- No separate “expenses” table; everything is transaction-centric.

---

## 3. User Role Module → Permission System

### Overview
Uses **Spatie Laravel Permission**: roles and permissions with **business scoping**. Roles belong to a business; users get roles; permissions are attached to roles (and optionally directly to users). Admin/superadmin bypass is in `AuthServiceProvider`.

### Database (Spatie + custom)
- **permissions** – id, name, guard_name (e.g. web)
- **roles** – id, name, guard_name, **business_id** (FK → business), is_default, is_service_staff (custom)
- **model_has_permissions** – permission_id, model_type, model_id (polymorphic: User)
- **model_has_roles** – role_id, model_type, model_id (polymorphic: User)
- **role_has_permissions** – role_id, permission_id

Naming: role `name` = display name + `#` + business_id (e.g. `Admin#1`, `Cashier#1`) so same logical role name is unique per business.

### Models
- **User** – `HasRoles` trait (Spatie); `guard_name = 'web'`. Methods: `hasRole()`, `hasPermissionTo()`, `givePermissionTo()`, etc.
- **Spatie Role** – standard; used with `business_id` in app.
- **Spatie Permission** – standard; seeded in `PermissionsTableSeeder` (e.g. user.*, supplier.*, customer.*, product.*, expense.*, roles.*, asset.*, etc.).

### Permission flow
- **Check:** `auth()->user()->can('permission.name')` or `$user->hasRole('Admin#'.$business_id)`.
- **Admin bypass (AuthServiceProvider):**  
  - For abilities `backup`, `superadmin`, `manage_modules`: if user’s username is in `config('constants.administrator_usernames')`, allow.  
  - Else if user has role `Admin#<business_id>`, allow for other abilities.
- **Assign:** Role gets permissions via `$role->syncPermissions($permissions)`; user gets role via `$user->assignRole($role)` or `$user->assignRole('Admin#1')`. New permissions are created on-the-fly in `RoleController::__createPermissionIfNotExists()`.

### Controller: `RoleController`
- **index()** – list roles for current business (Role where business_id); DataTables; actions edit/delete (default roles like Admin protected).
- **create()** – form; permissions grouped by module (from `ModuleUtil::getModuleData('user_permissions')` and blade sections); selling price group permissions; “radio” options (e.g. expense_view: all_expense.access vs view_own_expense).
- **store()** – create Role with `name = $role_name.'#'.$business_id`, business_id, is_service_staff; __createPermissionIfNotExists(permissions); syncPermissions; handle radio_option (e.g. expense_view).
- **edit()** / **update()** – load role, pre-fill permissions; update role and sync permissions.
- **destroy()** – delete role (with checks).
- **Permissions:** `roles.view`, `roles.create`, `roles.update`, `roles.delete`.

### Role create/edit UI
- **Blade:** `role/create.blade.php`, `role/edit.blade.php` – large form with sections per module (Products, Purchase, Sale, Expense, Asset Management, Dashboard, Account, etc.).
- **Per module:** checkboxes for permissions (e.g. product.view, product.create); some modules have radio (e.g. expense: “Access all expense” vs “View own expense”).
- **Enabled modules:** sections shown only if module in `$enabled_modules` (e.g. Asset Management only when `asset_management` enabled).

### Summary (User Role / Permission)
- **Spatie** tables: permissions, roles, model_has_permissions, model_has_roles, role_has_permissions.
- **Business-scoped roles:** role name includes `#business_id`; roles filtered by business_id.
- **Admin bypass:** config administrator usernames; else role `Admin#business_id` gets full access for that business.
- **UI:** role CRUD with module-wise permission checkboxes and radio options; new permissions created if missing; module visibility from Settings (enabled_modules).

---

## Quick reference

| Module    | Main table(s)           | Entity / flow                          | Key relations / concepts                    |
|----------|-------------------------|----------------------------------------|---------------------------------------------|
| Contacts | contacts                | Single entity; type = customer/supplier/both | user_contact_access, business_id, scopes   |
| Expenses | transactions (+ expense_categories, transaction_payments) | Transaction type (expense/expense_refund) | TransactionUtil create/update, payment lines |
| User Role| permissions, roles, role_has_permissions, model_has_roles | Spatie + business_id on roles          | can(), HasRoles, Admin#business_id, Gate     |
