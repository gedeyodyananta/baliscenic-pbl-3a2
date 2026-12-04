<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_CUSTOMER = 'customer';
    public const ROLE_ADMIN = 'admin';
    public const ROLES = [self::ROLE_CUSTOMER, self::ROLE_ADMIN];

    // id standar Laravel (tidak perlu override $primaryKey)

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'is_active',
        'photo',
    ];

    protected $hidden = ['password', 'remember_token', 'auth_version'];

    protected static function booted(): void
    {
        static::updating(function (self $user): void {
            if ($user->isDirty(['email', 'username', 'password', 'role', 'is_active'])) {
                $user->auth_version = (string) Str::uuid();
                $user->setRememberToken(Str::random(60));
            }
        });
    }

    protected function casts(): array
    {
        return [
            'password'  => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool   { return $this->role === self::ROLE_ADMIN; }
    public function isCustomer(): bool { return $this->role === self::ROLE_CUSTOMER; }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function savedDestinations()
    {
        return $this->belongsToMany(Destination::class, 'saved_destinations')->withTimestamps();
    }

    public function vouchers()
    {
        return $this->hasMany(Voucher::class);
    }

    public function userNotifications()
    {
        return $this->hasMany(UserNotification::class);
    }

    public function unreadUserNotifications()
    {
        return $this->userNotifications()->visible()->unread();
    }
}
