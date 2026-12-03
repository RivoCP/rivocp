<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class WebDomain extends Model
{
    use RecordsDatalog;
    protected $table = 'web_domain';

    protected $primaryKey = 'domain_id';

    public $timestamps = false;

    protected $guarded = ['domain_id'];
}
