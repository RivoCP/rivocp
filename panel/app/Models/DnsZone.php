<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class DnsZone extends Model
{
    use RecordsDatalog;
    protected $table = 'dns_soa';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];
}
