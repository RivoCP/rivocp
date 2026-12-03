<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DnsZone extends Model
{
    protected $table = 'dns_soa';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];
}
