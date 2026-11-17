<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // id standar Laravel (tidak perlu override $primaryKey)

    protected $fillable = [
        'nama',
        'username',
        'email',
        'password',
        'role',
        'is_active',
        'foto_profil',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password'  => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool   { return $this->role === 'admin'; }
    public function isCustomer(): bool { return $this->role === 'customer'; }

    public function pemesanan()
    {
        return $this->hasMany(Pemesanan::class);
    }

    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class);
    }

    public function notifikasiBelumDibaca()
    {
        return $this->hasMany(Notifikasi::class)->where('sudah_dibaca', false);
    }
}
