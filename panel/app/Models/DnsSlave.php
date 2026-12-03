<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class DnsSlave extends Model
{
    use RecordsDatalog;

    protected $table = 'dns_slave';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];
}
