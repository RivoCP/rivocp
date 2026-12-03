<?php

namespace App\Models;

use App\Models\Concerns\BelongsToIspconfigTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class WebFolder extends Model
{
    use BelongsToIspconfigTenant;
    use RecordsDatalog;

    protected $table = 'web_folder';

    protected $primaryKey = 'web_folder_id';

    public $timestamps = false;

    protected $guarded = ['web_folder_id'];
}
