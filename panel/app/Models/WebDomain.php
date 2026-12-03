<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebDomain extends Model
{
    protected $table = 'web_domain';

    protected $primaryKey = 'domain_id';

    public $timestamps = false;

    protected $guarded = ['domain_id'];
}
