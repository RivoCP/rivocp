<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use RecordsDatalog;
    protected $table = 'client';

    protected $primaryKey = 'client_id';

    public $timestamps = false;

    protected $guarded = ['client_id'];

    protected $hidden = ['password'];
}
