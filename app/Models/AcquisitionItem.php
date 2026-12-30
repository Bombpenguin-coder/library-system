<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcquisitionItem extends Model
{
    protected $fillable = [
        'acquisition_id',
        'book_id',
        'quantity',
        'unit_cost',
        'line_total',
        'accession_prefix',
    ];

    protected function casts(): array
    {
        return [
            'unit_cost' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function acquisition(): BelongsTo
    {
        return $this->belongsTo(Acquisition::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}