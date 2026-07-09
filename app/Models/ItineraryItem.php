<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItineraryItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'day_id',
        'type',
        'title',
        'meta',
        'start_at',
        'duration_min',
        'sort_order',
    ];

    protected $casts = [
        'meta' => 'array',
        'start_at' => 'datetime',
        'duration_min' => 'integer',
        'sort_order' => 'integer',
    ];

    public function day(): BelongsTo
    {
        return $this->belongsTo(ItineraryDay::class, 'day_id');
    }
}
