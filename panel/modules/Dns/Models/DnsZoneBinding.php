<?php

namespace RivoCP\Dns\Models;

use App\Models\Concerns\BelongsToRivoTenant;
use App\Models\DnsZone;
use Illuminate\Database\Eloquent\Model;

class DnsZoneBinding extends Model
{
    use BelongsToRivoTenant;

    protected $table = 'rivo_dns_zone_bindings';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function zone()
    {
        return $this->belongsTo(DnsZone::class, 'zone_id', 'id');
    }

    public function provider()
    {
        return $this->belongsTo(DnsProvider::class, 'provider_id', 'id');
    }
}
