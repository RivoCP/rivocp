<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $table = 'client';

    protected $primaryKey = 'client_id';

    public $timestamps = false;

    protected $guarded = ['client_id'];

    protected $hidden = ['password'];
}
