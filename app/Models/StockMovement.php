<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    public const TYPE_IN = 'in';
    public const TYPE_OUT = 'out';
    public const TYPE_ADJUST = 'adjust';
    public const TYPE_RELEASE = 'release';
    public const TYPE_RETURN = 'return';
    public const TYPE_DAMAGE = 'damage';
    public const TYPE_LOST = 'lost';
    public const TYPE_CORRECTION = 'correction';

    public const TYPES = [
        self::TYPE_IN,
        self::TYPE_OUT,
        self::TYPE_ADJUST,
        self::TYPE_RELEASE,
        self::TYPE_RETURN,
        self::TYPE_DAMAGE,
        self::TYPE_LOST,
        self::TYPE_CORRECTION,
    ];

    protected $fillable = [
        'item_id',
        'user_id',
        'reference_type',
        'reference_id',
        'movement_type',
        'quantity_before',
        'quantity_changed',
        'quantity_after',
        'remarks',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
