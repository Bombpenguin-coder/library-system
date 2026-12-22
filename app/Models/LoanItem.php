<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoanItem extends Model
{
    protected $fillable = [
        'loan_id',
        'book_copy_id',
        'original_due_date',
        'due_date',
        'renewal_count',
        'returned_at',
        'received_by',
        'return_condition',
        'damage_notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'original_due_date' => 'date',
            'due_date' => 'date',
            'renewal_count' => 'integer',
            'returned_at' => 'datetime',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class);
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class);
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('returned_at')->where('status', 'borrowed');
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->active()->whereDate('due_date', '<', today());
    }

    public function getIsOverdueAttribute(): bool
    {
        return is_null($this->returned_at)
            && $this->status === 'borrowed'
            && $this->due_date !== null
            && $this->due_date->isBefore(today());
    }

    public function getDaysOverdueAttribute(): int
    {
        if (! $this->is_overdue) {
            return 0;
        }

        return (int) $this->due_date->startOfDay()->diffInDays(today());
    }
}