<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('intakes', function (Blueprint $table): void {
            $table->boolean('is_demo')->default(false);
            $table->date('offer_deadline_on')->nullable();
            $table->json('admissions_policy')->nullable();
        });
        Schema::table('college_applications', function (Blueprint $table): void {
            $table->json('admissions_snapshot')->nullable();
            $table->json('offer_details')->nullable();
            $table->timestamp('offer_expires_at')->nullable();
            $table->timestamp('offer_accepted_at')->nullable();
        });
        Schema::table('application_documents', function (Blueprint $table): void {
            $table->boolean('is_required')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('application_documents', fn (Blueprint $table) => $table->dropColumn('is_required'));
        Schema::table('college_applications', fn (Blueprint $table) => $table->dropColumn(['admissions_snapshot', 'offer_details', 'offer_expires_at', 'offer_accepted_at']));
        Schema::table('intakes', fn (Blueprint $table) => $table->dropColumn(['is_demo', 'offer_deadline_on', 'admissions_policy']));
    }
};
