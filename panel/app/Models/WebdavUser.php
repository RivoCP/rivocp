<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRivoTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class WebdavUser extends Model
{
    use BelongsToRivoTenant;
    use RecordsDatalog;

    protected $table = 'webdav_user';

    protected $primaryKey = 'webdav_user_id';

    public $timestamps = false;

    protected $guarded = ['webdav_user_id'];

    protected $hidden = ['password'];
}
