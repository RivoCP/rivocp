<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRivoTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class DnsRecord extends Model
{
    use BelongsToRivoTenant;
    use RecordsDatalog;

    protected $table = 'dns_rr';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function dnsZone()
    {
        return $this->belongsTo(DnsZone::class, 'zone', 'id');
    }
}
