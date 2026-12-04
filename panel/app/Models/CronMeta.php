<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CronMeta extends Model
{
    protected $table = 'rivo_cron_meta';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function cron()
    {
        return $this->belongsTo(Cron::class, 'cron_id', 'id');
    }
}
