<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ContactInquiry extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'subject', 'booking_reference', 'message'];

    protected $casts = ['read_at' => 'datetime'];

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }
}
