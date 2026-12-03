<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRivoTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class WebDatabaseUser extends Model
{
    use BelongsToRivoTenant;
    use RecordsDatalog;

    protected $table = 'web_database_user';

    protected $primaryKey = 'database_user_id';

    public $timestamps = false;

    protected $guarded = ['database_user_id'];

    protected $hidden = ['database_password', 'database_password_mongo'];
}
