<?php

namespace App\Models;

use App\Models\Concerns\BelongsToIspconfigTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class SpamfilterWblist extends Model
{
    use BelongsToIspconfigTenant;
    use RecordsDatalog;

    protected $table = 'spamfilter_wblist';

    protected $primaryKey = 'wblist_id';

    public $timestamps = false;

    protected $guarded = ['wblist_id'];
}
