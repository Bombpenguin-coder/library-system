<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255)->index();
            $table->string('subtitle', 255)->nullable();
            $table->string('material_type', 30)->default('textbook')->index();
            $table->string('isbn', 30)->nullable()->index();
            $table->string('call_number', 100)->nullable()->index();
            $table->string('edition', 50)->nullable();
            $table->unsignedSmallInteger('copyright_year')->nullable();
            $table->unsignedSmallInteger('publication_year')->nullable();
            $table->text('subject_keywords')->nullable();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('publisher_id')->nullable()->constrained()->nullOnDelete();
            $table->string('cover_path', 255)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};