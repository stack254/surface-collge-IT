<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('college_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('intake_id')->constrained()->restrictOnDelete();
            $table->foreignId('inquiry_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('email', 254);
            $table->string('phone', 30)->nullable();
            $table->string('status')->default('submitted');
            $table->timestamps();
            $table->index(['intake_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('college_applications');
    }
};
