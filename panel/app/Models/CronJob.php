<?php

namespace App\Models;

use App\Models\Concerns\BelongsToIspconfigTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class CronJob extends Model
{
    use BelongsToIspconfigTenant;
    use RecordsDatalog;

    protected $table = 'cron';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];
}
