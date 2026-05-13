<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportSchedule extends Model
{
    use HasFactory;

    protected $fillable = ['report_config_id', 'frequency', 'recipient_emails_json', 'next_run_at', 'is_enabled'];

    protected function casts(): array
    {
        return ['recipient_emails_json' => 'array', 'next_run_at' => 'datetime', 'is_enabled' => 'boolean'];
    }

    public function reportConfig(): BelongsTo
    {
        return $this->belongsTo(ReportConfig::class);
    }
}
