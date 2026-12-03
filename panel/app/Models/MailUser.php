<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRivoTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class MailUser extends Model
{
    use BelongsToRivoTenant;
    use RecordsDatalog;

    protected $table = 'mail_user';

    protected $primaryKey = 'mailuser_id';

    public $timestamps = false;

    protected $guarded = ['mailuser_id'];

    protected $hidden = ['password'];
}
