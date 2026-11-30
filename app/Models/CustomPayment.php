<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomPayment extends Model
{
    protected $table = 'custom_payments';

    /** created_at / updated_at diisi default MySQL (CURRENT_TIMESTAMP / ON UPDATE), sama seperti versi lama. */
    public $timestamps = false;

    protected $guarded = [];
}
