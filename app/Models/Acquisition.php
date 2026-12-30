<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Acquisition extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'reference_no',
        'supplier_id',
        'acquired_at',
        'acquisition_method',
        'status',
        'total_cost',
        'remarks',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'acquired_at' => 'date',
            'total_cost' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(AcquisitionItem::class);
    }
}