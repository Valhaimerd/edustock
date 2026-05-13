<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BorrowRequest extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_RELEASED = 'released';
    public const STATUS_RETURNED = 'returned';
    public const STATUS_OVERDUE = 'overdue';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_DAMAGED = 'damaged';
    public const STATUS_LOST = 'lost';
    public const STATUS_PARTIALLY_RETURNED = 'partially_returned';

    /**
     * Legacy seeded value kept only for data normalization and old records.
     */
    public const STATUS_DAMAGED_LOST = 'damaged_lost';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_RELEASED,
        self::STATUS_RETURNED,
        self::STATUS_OVERDUE,
        self::STATUS_CANCELLED,
        self::STATUS_DAMAGED,
        self::STATUS_LOST,
        self::STATUS_PARTIALLY_RETURNED,
    ];

    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_RELEASED,
        self::STATUS_OVERDUE,
        self::STATUS_PARTIALLY_RETURNED,
    ];

    public const TERMINAL_STATUSES = [
        self::STATUS_REJECTED,
        self::STATUS_RETURNED,
        self::STATUS_CANCELLED,
        self::STATUS_DAMAGED,
        self::STATUS_LOST,
    ];

    protected $fillable = [
        'request_no',
        'borrower_id',
        'approved_by',
        'purpose',
        'status',
        'requested_at',
        'due_date',
        'approved_at',
        'released_at',
        'closed_at',
        'staff_remarks',
        'row_version',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'due_date' => 'datetime',
            'approved_at' => 'datetime',
            'released_at' => 'datetime',
            'closed_at' => 'datetime',
            'row_version' => 'integer',
        ];
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BorrowRequestItem::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, self::TERMINAL_STATUSES, true);
    }

    public function isBorrowerCancellable(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isStaffCancellable(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_APPROVED], true);
    }

    public function isReleasable(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isReturnable(): bool
    {
        return in_array($this->status, [self::STATUS_RELEASED, self::STATUS_OVERDUE, self::STATUS_PARTIALLY_RETURNED], true);
    }

    public function isOverdueEligible(): bool
    {
        return in_array($this->status, [self::STATUS_RELEASED, self::STATUS_PARTIALLY_RETURNED], true)
            && $this->due_date
            && $this->due_date->isPast();
    }
}
