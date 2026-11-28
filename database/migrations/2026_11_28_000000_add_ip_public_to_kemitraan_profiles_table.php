<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kemitraan_profiles', function (Blueprint $table) {
            $table->string('ip_public', 45)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('kemitraan_profiles', function (Blueprint $table) {
            $table->dropColumn('ip_public');
        });
    }
};
