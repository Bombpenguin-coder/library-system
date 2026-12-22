<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fine extends Model
{
    protected $fillable = [
        'loan_item_id',
        'borrower_id',
        'reason',
        'amount',
        'status',
        'assessed_by',
        'waived_by',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function loanItem(): BelongsTo
    {
        return $this->belongsTo(LoanItem::class);
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(Borrower::class);
    }

    public function assessedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    public function waivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FinePayment::class);
    }

    public function getBalanceAttribute(): float
    {
        if ($this->status === 'waived') {
            return 0.0;
        }

        $paid = $this->relationLoaded('payments')
            ? $this->payments->sum('amount_paid')
            : $this->payments()->sum('amount_paid');

        return max(0.0, round((float) $this->amount - (float) $paid, 2));
    }
}