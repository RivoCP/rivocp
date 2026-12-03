<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class Server extends Model
{
    use RecordsDatalog;
    protected $table = 'server';

    protected $primaryKey = 'server_id';

    public $timestamps = false;

    protected $guarded = ['server_id'];
}
