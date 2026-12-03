<?php

namespace App\Models;

use App\Models\Concerns\BelongsToIspconfigTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class WebDomain extends Model
{
    use BelongsToIspconfigTenant;
    use RecordsDatalog;
    protected $table = 'web_domain';

    protected $primaryKey = 'domain_id';

    public $timestamps = false;

    protected $guarded = ['domain_id'];

    public function serverPhp()
    {
        return $this->belongsTo(ServerPhp::class, 'server_php_id', 'server_php_id');
    }

    public function server()
    {
        return $this->belongsTo(Server::class, 'server_id', 'server_id');
    }

    public function databases()
    {
        return $this->hasMany(WebDatabase::class, 'parent_domain_id', 'domain_id');
    }

    public function ftpUsers()
    {
        return $this->hasMany(FtpUser::class, 'parent_domain_id', 'domain_id');
    }

    public function shellUsers()
    {
        return $this->hasMany(ShellUser::class, 'parent_domain_id', 'domain_id');
    }

    public function cronJobs()
    {
        return $this->hasMany(CronJob::class, 'parent_domain_id', 'domain_id');
    }
}
