<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClusterMigration extends Model
{
    protected $table = 'rivo_cluster_migrations';

    protected $primaryKey = 'id';

    protected $guarded = ['id'];

    public function sourceServer()
    {
        return $this->belongsTo(Server::class, 'source_server_id', 'server_id');
    }

    public function targetServer()
    {
        return $this->belongsTo(Server::class, 'target_server_id', 'server_id');
    }
}
