<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnRecord extends Model
{
    use HasFactory;

    public const CONDITION_GOOD = 'good';
    public const CONDITION_DAMAGED = 'damaged';
    public const CONDITION_LOST = 'lost';
    public const CONDITION_INCOMPLETE = 'incomplete';

    protected $fillable = [
        'borrow_request_item_id',
        'received_by',
        'quantity_returned',
        'return_condition',
        'returned_at',
        'remarks',
    ];

    protected function casts(): array
    {
        return ['returned_at' => 'datetime'];
    }

    public function borrowRequestItem(): BelongsTo
    {
        return $this->belongsTo(BorrowRequestItem::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
