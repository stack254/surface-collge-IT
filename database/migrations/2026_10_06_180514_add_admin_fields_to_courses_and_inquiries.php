<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->string('image_path')->nullable();
            $table->string('image_alt', 160)->nullable();
            $table->text('requirements')->nullable();
        });
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->date('follow_up_on')->nullable();
            $table->index(['status', 'follow_up_on']);
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->dropForeign(['assigned_to']);
            $table->dropIndex(['status', 'follow_up_on']);
            $table->dropColumn(['assigned_to', 'follow_up_on']);
        });
        Schema::table('courses', function (Blueprint $table): void {
            $table->dropColumn(['image_path', 'image_alt', 'requirements']);
        });
    }
};
