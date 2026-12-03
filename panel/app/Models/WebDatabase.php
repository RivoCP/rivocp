<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRivoTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class WebDatabase extends Model
{
    use BelongsToRivoTenant;
    use RecordsDatalog;

    protected $table = 'web_database';

    protected $primaryKey = 'database_id';

    public $timestamps = false;

    protected $guarded = ['database_id'];
}
