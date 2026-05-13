<?php

namespace App\Console\Commands;

use App\Services\BorrowingService;
use Illuminate\Console\Command;

class MarkOverdueBorrowRequests extends Command
{
    protected $signature = 'borrowing:mark-overdue';

    protected $description = 'Mark released borrowing requests past their due date as overdue.';

    public function handle(BorrowingService $borrowingService): int
    {
        $count = $borrowingService->markOverdueRequests();
        $this->info("Marked {$count} borrow request(s) as overdue.");

        return self::SUCCESS;
    }
}
