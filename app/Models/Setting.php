<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = ['group', 'key', 'value', 'value_json', 'is_public'];

    protected function casts(): array
    {
        return ['value_json' => 'array', 'is_public' => 'boolean'];
    }
}
