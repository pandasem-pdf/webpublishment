<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('maintenance_plans')->restrictOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('state', 20)->default('open');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('actual_completion_date')->nullable();
            $table->decimal('actual_completion_hours', 12, 2)->nullable();
            $table->text('completion_evidence')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('return_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('closure_notes')->nullable();
            $table->timestamps();

            $table->index(['state', 'assigned_to']);
            $table->index('plan_id');
        });

        /*
         * One active work order per plan, enforced by the database rather than by
         * an interface check. SQLite and PostgreSQL both support partial indexes.
         */
        DB::statement("CREATE UNIQUE INDEX work_orders_one_active_per_plan ON work_orders (plan_id) WHERE state IN ('open', 'in_progress', 'submitted')");

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE work_orders ADD CONSTRAINT work_orders_completion_hours_non_negative CHECK (actual_completion_hours IS NULL OR actual_completion_hours >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('work_orders');
    }
};
