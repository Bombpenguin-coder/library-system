<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('school_year', 20)->index();
            $table->dateTime('started_at');
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('conducted_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 30)->default('in_progress')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_sessions');
    }
};