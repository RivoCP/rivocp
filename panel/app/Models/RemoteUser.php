<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class RemoteUser extends Model
{
    use RecordsDatalog;

    protected $table = 'remote_user';

    protected $primaryKey = 'remote_userid';

    public $timestamps = false;

    protected $guarded = ['remote_userid'];

    protected $hidden = ['remote_password'];
}
