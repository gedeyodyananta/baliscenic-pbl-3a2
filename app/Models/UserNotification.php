<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserNotification extends Model
{
    protected $fillable = [
        'user_id', 'booking_id', 'title', 'message', 'is_read',
    ];

    protected $casts = ['is_read' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public static function send(int $userId, string $title, string $message, ?int $bookingId = null): self
    {
        return self::create([
            'user_id' => $userId,
            'booking_id' => $bookingId,
            'title' => $title,
            'message' => $message,
            'is_read' => false,
        ]);
    }
}
