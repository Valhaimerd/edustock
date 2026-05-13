<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('brand', 120)->nullable()->after('description');
            $table->string('model', 120)->nullable()->after('brand');
            $table->string('serial_number', 120)->nullable()->after('model');
            $table->string('unit', 40)->default('pcs')->after('low_stock_threshold');
            $table->date('purchase_date')->nullable()->after('availability_status');
            $table->decimal('purchase_cost', 12, 2)->nullable()->after('purchase_date');
            $table->index('serial_number');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropIndex(['serial_number']);
            $table->dropColumn(['brand', 'model', 'serial_number', 'unit', 'purchase_date', 'purchase_cost']);
        });
    }
};
