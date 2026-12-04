<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class MailServerHardening extends Model
{
    use RecordsDatalog;

    protected $table = 'rivo_mail_server_hardening';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function server()
    {
        return $this->belongsTo(Server::class, 'server_id', 'server_id');
    }
}
