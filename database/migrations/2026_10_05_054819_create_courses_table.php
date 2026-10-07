<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('subject', 100);
            $table->text('summary');
            $table->text('description');
            $table->unsignedSmallInteger('duration_weeks');
            $table->unsignedInteger('fee_kes');
            $table->json('curriculum');
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->index(['is_published', 'subject']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
