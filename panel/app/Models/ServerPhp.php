<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class ServerPhp extends Model
{
    use RecordsDatalog;

    protected $table = 'server_php';

    protected $primaryKey = 'server_php_id';

    public $timestamps = false;

    protected $guarded = ['server_php_id'];

    public function server()
    {
        return $this->belongsTo(Server::class, 'server_id', 'server_id');
    }
}
