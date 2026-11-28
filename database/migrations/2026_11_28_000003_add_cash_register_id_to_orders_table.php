<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('cash_register_id')
                ->nullable()
                ->after('cashier_id')
                ->constrained('cash_registers')
                ->nullOnDelete();

            $table->index(['cash_register_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['cash_register_id', 'status']);
            $table->dropConstrainedForeignId('cash_register_id');
        });
    }
};
