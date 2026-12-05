<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('rack_location', 50)->nullable()->after('minimum_stock');
            $table->date('expiry_date')->nullable()->after('rack_location');
        });

        Schema::table('pos_sales', function (Blueprint $table) {
            $table->unsignedBigInteger('discount_amount')->default(0)->after('total_amount');
            $table->string('status', 20)->default('completed')->after('payment_method');
            $table->string('void_reason', 255)->nullable()->after('notes');
            $table->foreignId('voided_by')->nullable()->after('void_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable()->after('voided_by');
        });
    }

    public function down(): void
    {
        Schema::table('pos_sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('voided_by');
            $table->dropColumn(['discount_amount', 'status', 'void_reason', 'voided_at']);
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['rack_location', 'expiry_date']);
        });
    }
};