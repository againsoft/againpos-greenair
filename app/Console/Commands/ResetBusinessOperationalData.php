<?php

namespace App\Console\Commands;

use App\Business;
use App\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetBusinessOperationalData extends Command
{
    protected $signature = 'pos:reset-business-data {--force : Run without confirmation prompt}';

    protected $description = 'Remove products, contacts, transactions, staff, payroll, cashbook, and related data while keeping users, business settings, locations, roles, and account definitions.';

    protected function tablesToTruncate(): array
    {
        return [
            'transaction_sell_lines_purchase_lines',
            'sell_line_warranties',
            'transaction_payments',
            'transaction_sell_lines',
            'purchase_lines',
            'stock_adjustment_lines',
            'cash_denominations',
            'cash_register_transactions',
            'account_transactions',
            'bookings',
            'transactions',
            'as_company_loan_transactions',
            'as_payroll_payments',
            'as_payroll',
            'as_staff_transactions',
            'as_staff',
            'as_investor_transactions',
            'as_investors',
            'as_company_loans',
            'as_cash_book',
            'as_cash_opening_balance',
            'as_cash_book_categories',
            'asset_management',
            'liability_management',
            'asset_transactions',
            'liability_transactions',
            'whatsapp_logs',
            'as_staff_transaction_types',
            'discount_variations',
            'discounts',
            'user_contact_access',
            'categorizables',
            'product_locations',
            'variation_location_details',
            'variation_group_prices',
            'product_racks',
            'res_product_modifier_sets',
            'variations',
            'product_variations',
            'products',
            'contacts',
            'brands',
            'categories',
            'units',
            'tax_rates',
            'expense_categories',
            'group_sub_taxes',
            'customer_groups',
            'selling_price_groups',
            'warranties',
            'variation_value_templates',
            'variation_templates',
            'reference_counts',
            'types_of_services',
            'res_tables',
            'cash_registers',
            'document_and_notes',
            'dashboard_configurations',
            'notifications',
            'oauth_access_tokens',
            'oauth_refresh_tokens',
            'oauth_auth_codes',
            'sessions',
            'password_resets',
        ];
    }

    public function handle(): int
    {
        if (app()->environment('production') && ! $this->option('force')) {
            $this->error('In production you must pass --force after taking a backup.');

            return self::FAILURE;
        }

        if (! $this->option('force')) {
            $this->warn('This permanently deletes operational data (products, contacts, sales, purchases, stock, staff, payroll, cashbook, investors, loans, etc.).');
            $this->warn('Users, business records, locations, invoice layouts/schemes, roles, permissions, currencies, and account definitions (without balances) are kept.');
            if (! $this->confirm('Do you have a database backup and want to continue?')) {
                $this->info('Aborted.');

                return self::SUCCESS;
            }
        }

        $activityTable = config('activitylog.table_name', 'activity_log');

        Schema::disableForeignKeyConstraints();

        try {
            if (Schema::hasColumn('users', 'crm_contact_id')) {
                DB::table('users')->update(['crm_contact_id' => null]);
            }

            foreach ($this->tablesToTruncate() as $table) {
                $this->truncateIfExists($table);
            }

            if (Schema::hasTable($activityTable)) {
                $this->truncateIfExists($activityTable);
            }

            $this->deleteOperationalMedia();

            $this->reseedStaffTransactionTypes();
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        Artisan::call('cache:clear');
        $this->info('Operational data cleared. Cache cleared. Re-add units, tax rates, categories/brands as needed before products. Barcode label templates (barcodes table) were kept.');

        return self::SUCCESS;
    }

    protected function truncateIfExists(string $table): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }
        DB::table($table)->truncate();
        $this->line("Truncated: {$table}");
    }

    protected function deleteOperationalMedia(): void
    {
        if (! Schema::hasTable('media')) {
            return;
        }

        $deleted = DB::table('media')
            ->whereNotIn('model_type', [User::class, Business::class])
            ->delete();

        $this->line("Deleted {$deleted} media row(s) (kept User and Business media).");
    }

    protected function reseedStaffTransactionTypes(): void
    {
        if (! Schema::hasTable('as_staff_transaction_types') || ! Schema::hasTable('business')) {
            return;
        }

        $defaults = [
            ['code' => 'advance', 'name' => 'Advance', 'effect' => 'debit'],
            ['code' => 'loan', 'name' => 'Loan', 'effect' => 'debit'],
            ['code' => 'expense', 'name' => 'Expense', 'effect' => 'credit'],
            ['code' => 'return', 'name' => 'Return', 'effect' => 'credit'],
            ['code' => 'loan_return', 'name' => 'Loan Return', 'effect' => 'credit'],
            ['code' => 'salary', 'name' => 'Salary', 'effect' => 'credit'],
        ];

        $now = now();

        foreach (DB::table('business')->pluck('id') as $businessId) {
            foreach ($defaults as $d) {
                DB::table('as_staff_transaction_types')->insert([
                    'business_id' => $businessId,
                    'code' => $d['code'],
                    'name' => $d['name'],
                    'effect' => $d['effect'],
                    'is_system' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $this->line('Reseeded as_staff_transaction_types for each business.');
    }
}
