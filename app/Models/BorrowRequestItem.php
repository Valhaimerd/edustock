<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BorrowRequestItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'borrow_request_id',
        'item_id',
        'quantity_requested',
        'quantity_released',
        'condition_before',
        'condition_after',
    ];

    public function borrowRequest(): BelongsTo
    {
        return $this->belongsTo(BorrowRequest::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function returnRecords(): HasMany
    {
        return $this->hasMany(ReturnRecord::class);
    }

    public function returnedQuantity(): int
    {
        if ($this->relationLoaded('returnRecords')) {
            return (int) $this->returnRecords->sum('quantity_returned');
        }

        return (int) $this->returnRecords()->sum('quantity_returned');
    }

    public function remainingReturnQuantity(): int
    {
        return max(0, (int) $this->quantity_released - $this->returnedQuantity());
    }

    public function hasOutstandingRelease(): bool
    {
        return $this->remainingReturnQuantity() > 0;
    }
}
