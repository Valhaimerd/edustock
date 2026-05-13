<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use HasFactory, SoftDeletes;

    public const CONDITION_NEW = 'new';
    public const CONDITION_GOOD = 'good';
    public const CONDITION_FAIR = 'fair';
    public const CONDITION_DAMAGED = 'damaged';
    public const CONDITION_FOR_REPAIR = 'for_repair';
    public const CONDITION_LOST = 'lost';
    public const CONDITION_RETIRED = 'retired';

    public const AVAILABILITY_AVAILABLE = 'available';
    public const AVAILABILITY_LOW_STOCK = 'low_stock';
    public const AVAILABILITY_BORROWED = 'borrowed';
    public const AVAILABILITY_UNAVAILABLE = 'unavailable';
    public const AVAILABILITY_ARCHIVED = 'archived';

    public const CONDITIONS = [
        self::CONDITION_NEW,
        self::CONDITION_GOOD,
        self::CONDITION_FAIR,
        self::CONDITION_DAMAGED,
        self::CONDITION_FOR_REPAIR,
        self::CONDITION_LOST,
        self::CONDITION_RETIRED,
    ];

    public const AVAILABILITIES = [
        self::AVAILABILITY_AVAILABLE,
        self::AVAILABILITY_LOW_STOCK,
        self::AVAILABILITY_BORROWED,
        self::AVAILABILITY_UNAVAILABLE,
        self::AVAILABILITY_ARCHIVED,
    ];

    protected $fillable = [
        'category_id',
        'location_id',
        'asset_code',
        'name',
        'description',
        'brand',
        'model',
        'serial_number',
        'quantity_available',
        'quantity_total',
        'low_stock_threshold',
        'unit',
        'condition_status',
        'availability_status',
        'purchase_date',
        'purchase_cost',
        'row_version',
    ];

    protected function casts(): array
    {
        return [
            'quantity_available' => 'integer',
            'quantity_total' => 'integer',
            'low_stock_threshold' => 'integer',
            'purchase_date' => 'date',
            'purchase_cost' => 'decimal:2',
            'row_version' => 'integer',
        ];
    }

    public function getQuantityAttribute(): int
    {
        return $this->quantity_available;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ItemImage::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function borrowRequestItems(): HasMany
    {
        return $this->hasMany(BorrowRequestItem::class);
    }
}
