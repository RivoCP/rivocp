<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientTemplate extends Model
{
    protected $table = 'client_template';

    protected $primaryKey = 'template_id';

    public $timestamps = false;

    protected $guarded = ['template_id'];
}
