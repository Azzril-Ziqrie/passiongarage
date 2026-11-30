<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LookbookYearTitle extends Model
{
    protected $table = 'lookbook_year_titles';

    protected $primaryKey = 'year';

    public $incrementing = false;

    /** created_at / updated_at diisi default MySQL (CURRENT_TIMESTAMP / ON UPDATE), sama seperti versi lama. */
    public $timestamps = false;

    protected $guarded = [];
}
