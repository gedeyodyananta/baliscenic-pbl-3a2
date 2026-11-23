<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $fillable = [
        'booking_type',
        'user_id',
        'tour_id',
        'day_tour_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'travel_date',
        'guests_count',
        'special_requirements',
        'status',
        'payment_status',
        'inquiry_status',
        'admin_notes',
        'country',
        'replied_at',
        'payment_proof_path',
        'payment_proof_uploaded_at',
        'payment_bank',
        'payment_ref',
    ];

    protected $casts = [
        'tour_id'                    => 'integer',
        'day_tour_id'                => 'integer',
        'travel_date'                => 'date',
        'guests_count'               => 'integer',
        'replied_at'                 => 'datetime',
        'payment_proof_uploaded_at'  => 'datetime',
    ];

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function dayTour(): BelongsTo
    {
        return $this->belongsTo(DayTour::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
