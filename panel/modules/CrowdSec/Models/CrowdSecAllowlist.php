<?php

namespace RivoCP\CrowdSec\Models;

use Illuminate\Database\Eloquent\Model;

class CrowdSecAllowlist extends Model
{
    protected $table = 'rivo_crowdsec_allowlists';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];
}
