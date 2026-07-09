<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlannerRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'trip_id',
        'provider',
        'latency_ms',
        'status', // pending|generating|success|failed
        'error_message',
    ];

    protected $casts = [
        'latency_ms' => 'integer',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
