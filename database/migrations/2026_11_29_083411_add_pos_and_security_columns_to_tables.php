<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('kasir')->after('email');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->string('barcode', 64)->nullable()->unique()->after('item_code');
            $table->string('item_type', 100)->nullable()->after('name');
            $table->unsignedBigInteger('buy_price')->default(0)->after('unit');
            $table->unsignedBigInteger('sell_price')->default(0)->after('buy_price');
            $table->softDeletes();
        });

        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('unit_price')->default(0)->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('unit_price');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['barcode', 'item_type', 'buy_price', 'sell_price']);
            $table->dropSoftDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};