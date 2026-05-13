<?php

use App\Models\BorrowRequest;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('borrow_requests')
            ->where('status', BorrowRequest::STATUS_DAMAGED_LOST)
            ->update(['status' => BorrowRequest::STATUS_DAMAGED]);
    }

    public function down(): void
    {
        DB::table('borrow_requests')
            ->where('status', BorrowRequest::STATUS_DAMAGED)
            ->update(['status' => BorrowRequest::STATUS_DAMAGED_LOST]);
    }
};
