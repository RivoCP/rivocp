<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SysDatalog extends Model
{
    protected $table = 'sys_datalog';

    protected $primaryKey = 'datalog_id';

    public $timestamps = false;
}
