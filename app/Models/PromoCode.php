<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    protected $table = 'promo_codes';

    /** created_at / updated_at diisi default MySQL (CURRENT_TIMESTAMP / ON UPDATE), sama seperti versi lama. */
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
