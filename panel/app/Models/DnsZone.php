<?php

namespace App\Models;

use App\Models\Concerns\BelongsToIspconfigTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class DnsZone extends Model
{
    use BelongsToIspconfigTenant;
    use RecordsDatalog;
    protected $table = 'dns_soa';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function records()
    {
        return $this->hasMany(DnsRecord::class, 'zone', 'id');
    }
}
