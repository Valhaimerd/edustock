<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErrorLog extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'module', 'ip_address', 'severity', 'error_type', 'message', 'stack_reference', 'metadata_json', 'resolved_at', 'archived_at'];

    protected function casts(): array
    {
        return [
            'metadata_json' => 'array',
            'resolved_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
