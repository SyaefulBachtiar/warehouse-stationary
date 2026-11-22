<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Migrate qty_available from stocks to products.stock
        // Only run if stocks table exists
        if (Schema::hasTable('stocks')) {
            DB::statement('
                UPDATE products p
                JOIN stocks s ON p.id = s.product_id
                SET p.stock = s.qty_available
            ');
        }
    }

    public function down(): void
    {
        // Cannot reverse - original stocks data would be needed
    }
};
