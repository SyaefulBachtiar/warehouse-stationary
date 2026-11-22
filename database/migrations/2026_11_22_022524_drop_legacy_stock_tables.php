<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop foreign key to units only (units table will be dropped)
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
        });

        Schema::dropIfExists('stock_out_items');
        Schema::dropIfExists('stock_outs');
        Schema::dropIfExists('stock_in_items');
        Schema::dropIfExists('stock_ins');
        Schema::dropIfExists('stocks');
        Schema::dropIfExists('units');
        // KEEP: suppliers, customers (referenced by products)
    }

    public function down(): void
    {
        // Cannot fully reverse - tables dropped
        // Would need to recreate all legacy tables with original schema
    }
};
