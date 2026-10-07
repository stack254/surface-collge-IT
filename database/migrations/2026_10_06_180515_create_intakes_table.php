<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intakes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->date('starts_on');
            $table->date('deadline_on');
            $table->string('schedule');
            $table->string('format');
            $table->unsignedInteger('capacity');
            $table->string('status')->default('draft');
            $table->timestamps();
            $table->index(['status', 'starts_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intakes');
    }
};
