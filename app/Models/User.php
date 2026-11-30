<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** Akun pelanggan (tabel users versi lama: full_name, email, password bcrypt, role). */
class User extends Authenticatable
{
    protected $table = 'users';

    /** created_at / updated_at diisi default MySQL, sama seperti versi lama. */
    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['password'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /** Tabel lama tidak punya kolom remember_token. */
    public function getRememberTokenName(): string
    {
        return '';
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }
}
