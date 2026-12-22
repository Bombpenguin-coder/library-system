<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookCopy extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'book_id',
        'accession_number',
        'barcode',
        'shelf_location',
        'acquisition_date',
        'source',
        'cost',
        'condition',
        'status',
        'status_remarks',
    ];

    protected function casts(): array
    {
        return [
            'acquisition_date' => 'date',
            'cost' => 'decimal:2',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function loanItems(): HasMany
    {
        return $this->hasMany(LoanItem::class);
    }

    public function activeLoanItem(): HasOne
    {
        return $this->hasOne(LoanItem::class)
            ->whereNull('returned_at')
            ->where('status', 'borrowed');
    }

    public function lastLoanItem(): HasOne
    {
        return $this->hasOne(LoanItem::class)->latestOfMany();
    }

    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }
}