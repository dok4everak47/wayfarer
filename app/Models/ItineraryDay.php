<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItineraryDay extends Model
{
    use HasFactory;

    protected $fillable = [
        'trip_id',
        'day_index',
        'date',
        'day_budget',
    ];

    protected $casts = [
        'date' => 'date',
        'day_budget' => 'decimal:2',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ItineraryItem::class, 'day_id')->orderBy('sort_order')->orderBy('start_at');
    }
}
