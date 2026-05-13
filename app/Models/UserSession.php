<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSession extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'session_id', 'ip_address', 'user_agent', 'last_activity_at', 'force_logged_out_at', 'impersonated_by', 'metadata_json'];

    protected function casts(): array
    {
        return ['last_activity_at' => 'datetime', 'force_logged_out_at' => 'datetime', 'metadata_json' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function impersonator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonated_by');
    }
}
