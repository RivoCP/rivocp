<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class Firewall extends Model
{
    use RecordsDatalog;

    protected $table = 'firewall';

    protected $primaryKey = 'firewall_id';

    public $timestamps = false;

    protected $guarded = ['firewall_id'];
}
