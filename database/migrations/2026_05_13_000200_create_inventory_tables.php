<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('code', 50)->unique();
            $table->string('status', 30)->default('active')->index();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('created_at');
        });

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('building', 120)->nullable();
            $table->string('room', 80)->nullable();
            $table->foreignId('custodian_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
            $table->index('created_at');
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->string('asset_code', 80)->unique();
            $table->string('name', 180)->index();
            $table->text('description')->nullable();
            $table->integer('quantity_available')->default(0);
            $table->integer('quantity_total')->default(0);
            $table->integer('low_stock_threshold')->default(1);
            $table->string('condition_status', 40)->default('good')->index();
            $table->string('availability_status', 40)->default('available')->index();
            $table->unsignedInteger('row_version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['category_id', 'availability_status']);
            $table->index('location_id');
            $table->index('created_at');
        });

        Schema::create('item_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('image_path')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->index('item_id');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference_type', 80)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('movement_type', 40)->index();
            $table->integer('quantity_before')->default(0);
            $table->integer('quantity_changed')->default(0);
            $table->integer('quantity_after')->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->index('created_at');
            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('item_images');
        Schema::dropIfExists('items');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('categories');
    }
};
