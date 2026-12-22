<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('borrower_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->unsignedTinyInteger('max_books')->default(3);
            $table->unsignedSmallInteger('loan_days')->default(5);
            $table->boolean('allow_renewals')->default(true);
            $table->unsignedTinyInteger('max_renewals')->default(1);
            $table->decimal('daily_fine_rate', 8, 2)->default(0.00);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrower_types');
    }
};