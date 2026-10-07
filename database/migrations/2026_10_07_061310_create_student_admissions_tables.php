<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicants', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 254)->unique();
            $table->timestamp('email_verified_at');
            $table->timestamps();
        });
        Schema::create('applicant_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 254)->index();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
        Schema::table('college_applications', function (Blueprint $table): void {
            $table->foreignId('applicant_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('reference', 40)->nullable()->unique();
            $table->string('education', 100)->nullable();
            $table->text('statement')->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->string('source', 20)->default('staff');
        });
        DB::table('college_applications')->whereNull('reference')->orderBy('id')->chunkById(200, function ($applications): void {
            foreach ($applications as $application) {
                DB::table('college_applications')->where('id', $application->id)->update(['reference' => 'SCI-'.date('Y').'-'.Str::upper(Str::random(10))]);
            }
        });
        Schema::create('application_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('college_application_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('label', 120);
            $table->text('instructions')->nullable();
            $table->string('path')->nullable();
            $table->string('original_name', 180)->nullable();
            $table->string('mime', 100)->nullable();
            $table->unsignedInteger('size')->nullable();
            $table->string('status', 20)->default('requested');
            $table->text('review_note')->nullable();
            $table->timestamps();
        });
        Schema::create('application_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('college_application_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 30)->default('message');
            $table->string('subject', 180);
            $table->text('body');
            $table->string('delivery_status', 20)->default('queued');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
        Schema::create('enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('college_application_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('student_number', 40)->unique();
            $table->unsignedInteger('fee_kes');
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });
        Schema::create('fee_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('receipt_number', 40)->unique();
            $table->unsignedInteger('amount_kes');
            $table->string('method', 20);
            $table->string('reference', 100);
            $table->date('paid_on');
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('void_reason')->nullable();
            $table->timestamps();
            $table->unique(['enrollment_id', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_payments');
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('application_messages');
        Schema::dropIfExists('application_documents');
        Schema::table('college_applications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('applicant_id');
            $table->dropColumn(['reference', 'education', 'statement', 'consented_at', 'source']);
        });
        Schema::dropIfExists('applicant_access_tokens');
        Schema::dropIfExists('applicants');
    }
};
