<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyReport extends Model
{
    protected $table = 'daily_reports';

    protected $fillable = [
        'booking_id',
        'report_date',
        'health',
        'food',
        'drink',
        'activity',
        'cleanliness',
        'notes',
        'photo',
    ];

    protected $casts = [
        'report_date' => 'date',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
