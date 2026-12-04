<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class BackupTarget extends Model
{
    use RecordsDatalog;

    protected $table = 'rivo_backup_targets';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = [
        'ssh_key_encrypted',
        'passphrase_encrypted',
    ];

    protected $casts = [
        'ssh_key_encrypted' => 'encrypted',
        'passphrase_encrypted' => 'encrypted',
    ];

    public function server()
    {
        return $this->belongsTo(Server::class, 'server_id', 'server_id');
    }
}
