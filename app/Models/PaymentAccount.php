<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentAccount extends Model
{
    protected $fillable = [
        'type', 'bank_name', 'account_number', 'account_holder', 'qr_code_image', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function getDisplayNameAttribute(): string
    {
        return $this->type === 'qris'
            ? 'QRIS'
            : ($this->bank_name ?? '') . ' — ' . ($this->account_number ?? '') . ' a/n ' . ($this->account_holder ?? '');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
