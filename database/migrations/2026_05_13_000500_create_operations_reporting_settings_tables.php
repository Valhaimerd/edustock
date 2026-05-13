<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('import_type', 80)->index();
            $table->string('file_name');
            $table->integer('total_rows')->default(0);
            $table->integer('success_count')->default(0);
            $table->integer('failure_count')->default(0);
            $table->string('status', 40)->default('pending')->index();
            $table->string('error_report_path')->nullable();
            $table->jsonb('metadata_json')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('export_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('module', 80)->index();
            $table->string('format', 20);
            $table->jsonb('filters_json')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('report_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->string('report_type', 100)->index();
            $table->jsonb('filters_json');
            $table->jsonb('columns_json')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('created_at');
        });

        Schema::create('report_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_config_id')->constrained()->cascadeOnDelete();
            $table->string('frequency', 40)->default('monthly')->index();
            $table->jsonb('recipient_emails_json');
            $table->timestamp('next_run_at')->nullable()->index();
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('generated_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_type', 100)->index();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('file_type', 20)->index();
            $table->string('file_path');
            $table->timestamp('emailed_at')->nullable();
            $table->jsonb('metadata_json')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->string('backup_type', 40)->index();
            $table->string('status', 40)->default('pending')->index();
            $table->string('destination', 120)->nullable();
            $table->string('file_path')->nullable();
            $table->bigInteger('file_size')->nullable();
            $table->string('checksum_sha256', 64)->nullable();
            $table->timestamp('started_at')->nullable()->index();
            $table->timestamp('finished_at')->nullable();
            $table->text('error_message')->nullable();
            $table->jsonb('metadata_json')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 80)->index();
            $table->string('key', 120)->index();
            $table->text('value')->nullable();
            $table->jsonb('value_json')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();
            $table->unique(['group', 'key']);
        });

        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 120)->unique();
            $table->string('name', 150);
            $table->string('subject');
            $table->text('body');
            $table->string('status', 40)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_templates');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('backups');
        Schema::dropIfExists('generated_reports');
        Schema::dropIfExists('report_schedules');
        Schema::dropIfExists('report_configs');
        Schema::dropIfExists('export_logs');
        Schema::dropIfExists('import_batches');
    }
};
