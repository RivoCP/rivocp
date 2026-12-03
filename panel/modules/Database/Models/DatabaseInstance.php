<?php

namespace RivoCP\Database\Models;

use App\Models\Concerns\BelongsToIspconfigTenant;
use App\Models\Concerns\RecordsDatalog;
use App\Models\Server;
use Illuminate\Database\Eloquent\Model;
use RivoCP\Certificates\Models\Certificate;

class DatabaseInstance extends Model
{
    use BelongsToIspconfigTenant;
    use RecordsDatalog;

    protected $table = 'rivo_database_instances';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['password_hash'];

    public function server()
    {
        return $this->belongsTo(Server::class, 'server_id', 'server_id');
    }

    public function certificate()
    {
        return $this->belongsTo(Certificate::class, 'certificate_id', 'id');
    }
}
