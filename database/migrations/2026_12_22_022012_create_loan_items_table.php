<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained()->restrictOnDelete();
            $table->foreignId('book_copy_id')->constrained()->restrictOnDelete();
            $table->date('original_due_date');
            $table->date('due_date')->index();
            $table->unsignedTinyInteger('renewal_count')->default(0);
            $table->dateTime('returned_at')->nullable()->index();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('return_condition', 30)->nullable();
            $table->text('damage_notes')->nullable();
            $table->string('status', 30)->default('borrowed')->index(); // borrowed, returned, lost, damaged
            $table->timestamps();

            $table->index(['book_copy_id', 'returned_at']);
            $table->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_items');
    }
};