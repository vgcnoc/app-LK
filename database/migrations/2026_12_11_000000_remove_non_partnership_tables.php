<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Account, settings, notifications, areas and all partnership data are retained.
        foreach ([
            'commissions', 'upgrade_histories', 'customer_suspensions', 'transactions',
            'customers', 'sales', 'affiliates', 'resellers', 'income_categories',
            'expense_categories', 'materials', 'company_expense_types', 'internet_packages',
            'api_settings', 'api_billing_settings',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Pemulihan tabel yang dihapus memerlukan backup database sebelum migrasi.');
    }
};
