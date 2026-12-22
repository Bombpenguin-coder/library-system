<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fine_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fine_id')->constrained()->restrictOnDelete();
            $table->decimal('amount_paid', 10, 2);
            $table->string('payment_method', 30)->default('cash');
            $table->string('receipt_number', 100)->unique();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('paid_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fine_payments');
    }
};