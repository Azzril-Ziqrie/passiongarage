<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaseraWebhookEvent extends Model
{
    protected $table = 'kasera_webhook_events';

    protected $primaryKey = 'event_id';

    public $incrementing = false;

    protected $keyType = 'string';

    /** created_at / updated_at diisi default MySQL (CURRENT_TIMESTAMP / ON UPDATE), sama seperti versi lama. */
    public $timestamps = false;

    protected $guarded = [];
}
