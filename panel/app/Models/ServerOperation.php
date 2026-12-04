<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class ServerOperation extends Model
{
    use RecordsDatalog;

    protected $table = 'rivo_server_operations';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'disabled_monitor_crons' => 'array',
    ];

    public function server()
    {
        return $this->belongsTo(Server::class, 'server_id', 'server_id');
    }
}
