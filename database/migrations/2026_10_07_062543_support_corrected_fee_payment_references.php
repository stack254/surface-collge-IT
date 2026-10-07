<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_payments', function (Blueprint $table): void {
            $table->dropUnique(['enrollment_id', 'reference']);
            $table->string('active_reference_hash', 64)->nullable()->unique();
        });
        DB::table('fee_payments')->whereNull('voided_at')->orderBy('id')->chunkById(200, function ($payments): void {
            foreach ($payments as $payment) {
                DB::table('fee_payments')->where('id', $payment->id)->update(['active_reference_hash' => hash('sha256', $payment->enrollment_id.'|'.strtoupper(trim($payment->reference)))]);
            }
        });
    }

    public function down(): void
    {
        if (DB::table('fee_payments')->select('enrollment_id', 'reference')->groupBy('enrollment_id', 'reference')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Corrected payments share transaction references. Keep this migration applied to preserve the payment history.');
        }
        Schema::table('fee_payments', function (Blueprint $table): void {
            $table->dropUnique(['active_reference_hash']);
            $table->dropColumn('active_reference_hash');
            $table->unique(['enrollment_id', 'reference']);
        });
    }
};
