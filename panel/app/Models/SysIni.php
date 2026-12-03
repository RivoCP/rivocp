<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SysIni extends Model
{
    protected $table = 'sys_ini';

    protected $primaryKey = 'sysini_id';

    public $timestamps = false;

    protected $guarded = ['sysini_id'];
}
