<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    public const TYPE_SYSTEM = 'system';
    public const TYPE_WARNING = 'warning';
    public const TYPE_CRITICAL = 'critical';
    public const TYPE_REMINDER = 'reminder';

    protected $fillable = ['user_id', 'type', 'title', 'message', 'delivery_channel', 'read_at', 'sent_at', 'email_sent_at', 'sms_simulated_at', 'sse_event_id', 'metadata_json'];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'sent_at' => 'datetime',
            'email_sent_at' => 'datetime',
            'sms_simulated_at' => 'datetime',
            'metadata_json' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
