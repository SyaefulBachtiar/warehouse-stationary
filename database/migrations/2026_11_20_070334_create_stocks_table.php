<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('qty_available')->default(0);
            $table->integer('qty_reserved')->default(0);
            $table->timestamps();

            $table->unique('product_id'); // one stock record per product
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};