<?php

namespace App\Console\Commands;

use App\Mail\TestEduStockMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class SendTestMail extends Command
{
    protected $signature = 'edustock:mail-test {recipient? : Optional receiver email address}';

    protected $description = 'Send a Gmail SMTP test email for EduStock.';

    public function handle(): int
    {
        $recipient = (string) ($this->argument('recipient') ?: config('mail.test_to'));

        $validator = Validator::make(['recipient' => $recipient], [
            'recipient' => ['required', 'email'],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first('recipient') ?: 'A valid recipient email address is required.');

            return self::INVALID;
        }

        Mail::to($recipient)->send(new TestEduStockMail());

        $this->info("EduStock test email sent to {$recipient}.");

        return self::SUCCESS;
    }
}
