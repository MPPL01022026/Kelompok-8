<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('transaction_number', 30)->unique();
            $table->string('method', 20)->default('tunai')->index();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('amount_received', 12, 2);
            $table->decimal('change_amount', 12, 2)->default(0);
            $table->string('reference_number', 50)->nullable();
            $table->string('status', 20)->default('lunas');
            $table->dateTime('paid_at')->useCurrent()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
