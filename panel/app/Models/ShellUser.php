<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRivoTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class ShellUser extends Model
{
    use BelongsToRivoTenant;
    use RecordsDatalog;

    protected $table = 'shell_user';

    protected $primaryKey = 'shell_user_id';

    public $timestamps = false;

    protected $guarded = ['shell_user_id'];

    protected $hidden = ['password'];
}
