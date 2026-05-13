<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('backups', function (Blueprint $table) {
            if (! Schema::hasColumn('backups', 'triggered_by')) {
                $table->foreignId('triggered_by')->nullable()->after('checksum_sha256')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('backups', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('finished_at')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('backups', function (Blueprint $table) {
            if (Schema::hasColumn('backups', 'triggered_by')) {
                $table->dropConstrainedForeignId('triggered_by');
            }

            if (Schema::hasColumn('backups', 'completed_at')) {
                $table->dropColumn('completed_at');
            }
        });
    }
};
