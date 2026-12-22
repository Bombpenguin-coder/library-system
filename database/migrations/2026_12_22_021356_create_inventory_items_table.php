<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_copy_id')->constrained()->restrictOnDelete();
            $table->string('expected_status', 30);
            $table->string('found_status', 30)->nullable()->index(); // present, on_loan, missing, damaged, for_repair
            $table->text('remarks')->nullable();
            $table->dateTime('checked_at')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['inventory_session_id', 'book_copy_id']);
            $table->index(['inventory_session_id', 'found_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};