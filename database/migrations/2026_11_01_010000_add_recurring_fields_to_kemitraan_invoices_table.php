<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kemitraan_invoices', function (Blueprint $table) {
            $table->boolean('is_recurring_template')->default(false)->after('tipe_pembayaran');
            $table->foreignId('recurring_source_id')->nullable()->after('is_recurring_template')
                ->constrained('kemitraan_invoices')->nullOnDelete();
        });

        // Invoice Bulanan yang sudah ada menjadi template untuk periode berikutnya.
        DB::table('kemitraan_invoices')
            ->where('tipe_pembayaran', 'Bulanan')
            ->update(['is_recurring_template' => true]);
    }

    public function down(): void
    {
        Schema::table('kemitraan_invoices', function (Blueprint $table) {
            $table->dropForeign(['recurring_source_id']);
            $table->dropColumn(['is_recurring_template', 'recurring_source_id']);
        });
    }
};
