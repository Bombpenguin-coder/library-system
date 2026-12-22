<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BorrowerType extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'max_books',
        'loan_days',
        'allow_renewals',
        'max_renewals',
        'daily_fine_rate',
    ];

    protected function casts(): array
    {
        return [
            'max_books' => 'integer',
            'loan_days' => 'integer',
            'allow_renewals' => 'boolean',
            'max_renewals' => 'integer',
            'daily_fine_rate' => 'decimal:2',
        ];
    }

    public function borrowers(): HasMany
    {
        return $this->hasMany(Borrower::class);
    }
}