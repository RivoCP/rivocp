<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRivoTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class SpamfilterUser extends Model
{
    use BelongsToRivoTenant;
    use RecordsDatalog;

    protected $table = 'spamfilter_users';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];
}
