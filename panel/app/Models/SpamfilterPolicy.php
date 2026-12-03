<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class SpamfilterPolicy extends Model
{
    use RecordsDatalog;

    protected $table = 'spamfilter_policy';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];
}
