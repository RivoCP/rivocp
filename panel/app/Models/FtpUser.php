<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRivoTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class FtpUser extends Model
{
    use BelongsToRivoTenant;
    use RecordsDatalog;

    protected $table = 'ftp_user';

    protected $primaryKey = 'ftp_user_id';

    public $timestamps = false;

    protected $guarded = ['ftp_user_id'];

    protected $hidden = ['password'];
}
