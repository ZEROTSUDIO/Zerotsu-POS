<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->string('refund_number')->unique();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->foreignId('cash_register_id')->nullable()->constrained('cash_registers')->nullOnDelete();
            $table->foreignId('refunded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type')->default('full'); // full | partial
            $table->string('refund_method')->default('cash'); // cash | non_cash
            $table->unsignedBigInteger('amount');
            $table->boolean('restore_stock')->default(true);
            $table->string('reason');
            $table->timestamp('refunded_at');
            $table->timestamps();

            $table->index(['order_id', 'created_at']);
            $table->index(['cash_register_id', 'refund_method']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
