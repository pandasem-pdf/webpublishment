<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('subsystem', 96);
            $table->string('location', 128);
            $table->string('criticality', 24)->default('medium');
            $table->string('service_status', 24)->default('in_service');
            $table->boolean('uses_running_hours')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['vessel_id', 'subsystem']);
            $table->index('criticality');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
