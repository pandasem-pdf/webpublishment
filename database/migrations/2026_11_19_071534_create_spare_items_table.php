<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spare_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('description');
            $table->string('unit', 24);
            $table->decimal('quantity_on_hand', 12, 2)->default(0);
            $table->decimal('reorder_level', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE spare_items ADD CONSTRAINT spare_items_quantity_non_negative CHECK (quantity_on_hand >= 0)');
            DB::statement('ALTER TABLE spare_items ADD CONSTRAINT spare_items_reorder_non_negative CHECK (reorder_level >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('spare_items');
    }
};
