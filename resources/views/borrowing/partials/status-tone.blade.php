@php
    $tone = match ($status) {
        'approved', 'returned' => 'success',
        'pending', 'released', 'partially_returned' => 'warning',
        'rejected', 'cancelled', 'damaged', 'lost', 'overdue' => 'danger',
        default => 'neutral',
    };
@endphp
