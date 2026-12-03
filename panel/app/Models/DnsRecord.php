<?php

namespace App\Models;

use App\Models\Concerns\BelongsToIspconfigTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class DnsRecord extends Model
{
    use BelongsToIspconfigTenant;
    use RecordsDatalog;

    protected $table = 'dns_rr';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];
}
