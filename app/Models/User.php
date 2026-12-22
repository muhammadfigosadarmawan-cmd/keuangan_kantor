<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    public function transaksi() { return $this->hasMany(Transaksi::class); }
    public function isAdmin(): bool { return $this->role === 'admin'; }

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar_path',
        'currency',
        'date_format',
        'usd_to_idr_rate',
        'sgd_to_idr_rate',
        'eur_to_idr_rate',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'usd_to_idr_rate' => 'decimal:4',
        'sgd_to_idr_rate' => 'decimal:4',
        'eur_to_idr_rate' => 'decimal:4',
    ];
}
