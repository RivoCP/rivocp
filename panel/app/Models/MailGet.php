<?php

namespace App\Models;

use App\Models\Concerns\BelongsToIspconfigTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class MailGet extends Model
{
    use BelongsToIspconfigTenant;
    use RecordsDatalog;

    protected $table = 'mail_get';

    protected $primaryKey = 'mailget_id';

    public $timestamps = false;

    protected $guarded = ['mailget_id'];

    protected $hidden = ['source_password'];
}
