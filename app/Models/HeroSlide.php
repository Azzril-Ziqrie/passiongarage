<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HeroSlide extends Model
{
    protected $table = 'hero_slides';

    /** created_at / updated_at diisi default MySQL (CURRENT_TIMESTAMP / ON UPDATE), sama seperti versi lama. */
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
