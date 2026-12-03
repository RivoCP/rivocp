<?php

namespace RivoCP\CrowdSec\Models;

use Illuminate\Database\Eloquent\Model;

class CrowdSecDecision extends Model
{
    protected $table = 'rivo_crowdsec_decisions';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];
}
