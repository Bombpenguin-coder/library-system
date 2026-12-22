<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->string('accession_number', 100)->unique();
            $table->string('barcode', 100)->nullable()->unique();
            $table->string('shelf_location', 100)->nullable();
            $table->date('acquisition_date')->nullable();
            $table->string('source', 30)->nullable()->index();
            $table->decimal('cost', 10, 2)->nullable();
            $table->string('condition', 30)->default('good')->index();
            $table->string('status', 30)->default('available')->index();
            $table->text('status_remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['book_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_copies');
    }
};