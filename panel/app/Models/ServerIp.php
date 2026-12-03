<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class ServerIp extends Model
{
    use RecordsDatalog;

    protected $table = 'server_ip';

    protected $primaryKey = 'server_ip_id';

    public $timestamps = false;

    protected $guarded = ['server_ip_id'];
}
