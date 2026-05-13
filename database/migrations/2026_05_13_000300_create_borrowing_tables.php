<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('borrow_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_no', 40)->unique();
            $table->foreignId('borrower_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('purpose');
            $table->string('status', 40)->default('pending')->index();
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('due_date')->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->text('staff_remarks')->nullable();
            $table->unsignedInteger('row_version')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->index('borrower_id');
            $table->index('created_at');
        });

        Schema::create('borrow_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrow_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->integer('quantity_requested')->default(1);
            $table->integer('quantity_released')->default(0);
            $table->string('condition_before', 80)->nullable();
            $table->string('condition_after', 80)->nullable();
            $table->timestamps();
            $table->index('item_id');
            $table->index('created_at');
        });

        Schema::create('return_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrow_request_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('quantity_returned')->default(1);
            $table->string('return_condition', 40)->default('good')->index();
            $table->timestamp('returned_at')->useCurrent();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_records');
        Schema::dropIfExists('borrow_request_items');
        Schema::dropIfExists('borrow_requests');
    }
};
