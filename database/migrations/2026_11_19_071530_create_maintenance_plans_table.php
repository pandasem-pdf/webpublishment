<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->restrictOnDelete();
            $table->string('code', 32)->unique();
            $table->string('task');
            $table->string('trigger_type', 16);
            $table->unsignedInteger('interval_days')->nullable();
            $table->decimal('interval_hours', 12, 2)->nullable();
            $table->date('last_completion_date')->nullable();
            $table->decimal('last_completion_hours', 12, 2)->nullable();
            $table->string('source_label')->default('Synthetic teaching scenario');
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'trigger_type']);
            $table->index('asset_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE maintenance_plans ADD CONSTRAINT maintenance_plans_interval_days_positive CHECK (interval_days IS NULL OR interval_days > 0)');
            DB::statement('ALTER TABLE maintenance_plans ADD CONSTRAINT maintenance_plans_interval_hours_positive CHECK (interval_hours IS NULL OR interval_hours > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_plans');
    }
};
