<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class UpdateJob extends Model
{
    use RecordsDatalog;

    protected $table = 'rivo_update_jobs';

    public $timestamps = false;

    protected $fillable = [
        'server_id',
        'job_type',
        'channel',
        'patch_id',
        'payload_json',
        'status',
        'output',
        'requested_by',
        'created_at',
        'completed_at',
    ];
}
