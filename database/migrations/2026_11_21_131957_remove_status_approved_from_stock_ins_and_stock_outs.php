<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_ins', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['status', 'approved_by', 'approved_at']);
        });

        Schema::table('stock_outs', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['status', 'approved_by', 'approved_at']);
        });
    }

    public function down(): void
    {
        Schema::table('stock_ins', function (Blueprint $table) {
            $table->enum('status', ['draft', 'approved'])->default('draft')->after('notes');
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete()->after('status');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });

        Schema::table('stock_outs', function (Blueprint $table) {
            $table->enum('status', ['draft', 'approved'])->default('draft')->after('notes');
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete()->after('status');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });
    }
};
