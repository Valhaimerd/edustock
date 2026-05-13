<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneratedReport extends Model
{
    use HasFactory;

    protected $fillable = ['report_type', 'generated_by', 'file_type', 'file_path', 'emailed_at', 'metadata_json'];

    protected function casts(): array
    {
        return ['emailed_at' => 'datetime', 'metadata_json' => 'array'];
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
