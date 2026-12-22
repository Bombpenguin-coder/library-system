<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrower_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('loan_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('recipient_type', 30)->default('borrower'); // borrower, adviser, other
            $table->string('recipient_address', 150);
            $table->string('channel', 20)->index(); // email, sms
            $table->string('event_type', 40)->index(); // borrow_receipt, due_reminder, overdue_notice, fine_notice, announcement
            $table->string('subject', 200)->nullable();
            $table->text('message');
            $table->string('status', 20)->default('queued')->index(); // queued, sent, failed
            $table->text('error_message')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};