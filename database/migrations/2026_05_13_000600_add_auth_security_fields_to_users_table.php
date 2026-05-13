<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('mfa_attempt_count')->default(0)->after('mfa_expires_at');
            $table->timestamp('captcha_required_until')->nullable()->after('mfa_attempt_count')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['mfa_attempt_count', 'captcha_required_until']);
        });
    }
};
