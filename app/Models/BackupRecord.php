<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackupRecord extends Model
{
    use HasFactory;

    protected $table = 'backups';

    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_PROTECTED = 'protected';
    public const STATUS_DELETED = 'deleted';

    protected $fillable = ['backup_type', 'status', 'destination', 'file_path', 'file_size', 'checksum_sha256', 'triggered_by', 'started_at', 'finished_at', 'completed_at', 'error_message', 'metadata_json'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'finished_at' => 'datetime', 'completed_at' => 'datetime', 'metadata_json' => 'array'];
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    public function getCompletedAtAttribute($value)
    {
        $date = $value ?: ($this->attributes['finished_at'] ?? null);

        return $date ? $this->asDateTime($date) : null;
    }

    public function getRetentionStateAttribute(): string
    {
        if ($this->status === self::STATUS_DELETED) {
            return 'deleted';
        }

        if ($this->status === self::STATUS_PROTECTED || ($this->metadata_json['protected'] ?? false)) {
            return 'protected';
        }

        $retentionDays = (int) ($this->metadata_json['retention_days'] ?? config('backup.retention_days', 30));
        $completedAt = $this->completed_at ?? $this->created_at;

        if ($completedAt && $completedAt->lt(now()->subDays($retentionDays))) {
            return 'expired';
        }

        return 'active';
    }
}
