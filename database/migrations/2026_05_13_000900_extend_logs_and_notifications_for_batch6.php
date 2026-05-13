<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->timestamp('email_sent_at')->nullable()->after('sent_at');
            $table->timestamp('sms_simulated_at')->nullable()->after('email_sent_at');
            $table->index('read_at');
            $table->index('email_sent_at');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->text('description')->nullable()->after('action');
            $table->text('user_agent')->nullable()->after('ip_address');
            $table->timestamp('archived_at')->nullable()->after('severity')->index();
        });

        Schema::table('login_logs', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('reason')->index();
        });

        Schema::table('access_logs', function (Blueprint $table) {
            $table->text('user_agent')->nullable()->after('ip_address');
            $table->timestamp('archived_at')->nullable()->after('status_code')->index();
        });

        Schema::table('error_logs', function (Blueprint $table) {
            $table->string('ip_address', 45)->nullable()->after('module')->index();
            $table->jsonb('metadata_json')->nullable()->after('stack_reference');
            $table->timestamp('archived_at')->nullable()->after('resolved_at')->index();
        });
    }

    public function down(): void
    {
        Schema::table('error_logs', function (Blueprint $table) {
            $table->dropIndex(['ip_address']);
            $table->dropIndex(['archived_at']);
            $table->dropColumn(['ip_address', 'metadata_json', 'archived_at']);
        });

        Schema::table('access_logs', function (Blueprint $table) {
            $table->dropIndex(['archived_at']);
            $table->dropColumn(['user_agent', 'archived_at']);
        });

        Schema::table('login_logs', function (Blueprint $table) {
            $table->dropIndex(['archived_at']);
            $table->dropColumn('archived_at');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex(['archived_at']);
            $table->dropColumn(['description', 'user_agent', 'archived_at']);
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['read_at']);
            $table->dropIndex(['email_sent_at']);
            $table->dropColumn(['email_sent_at', 'sms_simulated_at']);
        });
    }
};
