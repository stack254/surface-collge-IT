<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('college_applications', function (Blueprint $table): void {
            $table->unsignedInteger('offer_fee_kes')->nullable();
            $table->timestamp('offered_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('college_applications', function (Blueprint $table): void {
            $table->dropColumn(['offer_fee_kes', 'offered_at']);
        });
    }
};
