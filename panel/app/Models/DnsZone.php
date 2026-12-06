<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRivoTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class DnsZone extends Model
{
    use BelongsToRivoTenant;
    use RecordsDatalog;
    protected $table = 'dns_soa';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function records()
    {
        return $this->hasMany(DnsRecord::class, 'zone', 'id');
    }

    public function zoneBinding()
    {
        return $this->hasOne(\RivoCP\Dns\Models\DnsZoneBinding::class, 'zone_id', 'id');
    }
}
