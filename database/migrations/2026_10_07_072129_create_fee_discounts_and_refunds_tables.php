<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_discounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('reference_number', 40)->unique();
            $table->uuid('request_key')->unique();
            $table->string('label', 120);
            $table->string('type', 20);
            $table->unsignedInteger('value');
            $table->unsignedInteger('amount_kes');
            $table->text('reason');
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('void_reason')->nullable();
            $table->timestamps();
        });
        Schema::create('fee_refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fee_payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('receipt_number', 40)->unique();
            $table->unsignedInteger('amount_kes');
            $table->string('method', 20);
            $table->string('reference', 100);
            $table->string('active_reference_hash', 64)->nullable()->unique();
            $table->date('refunded_on');
            $table->text('reason');
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('void_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_refunds');
        Schema::dropIfExists('fee_discounts');
    }
};
