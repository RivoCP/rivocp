<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Server extends Model
{
    protected $table = 'server';

    protected $primaryKey = 'server_id';

    public $timestamps = false;

    protected $guarded = ['server_id'];
}
