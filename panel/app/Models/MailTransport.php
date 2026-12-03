<?php

namespace App\Models;

use App\Models\Concerns\BelongsToIspconfigTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class MailTransport extends Model
{
    use BelongsToIspconfigTenant;
    use RecordsDatalog;

    protected $table = 'mail_transport';

    protected $primaryKey = 'transport_id';

    public $timestamps = false;

    protected $guarded = ['transport_id'];
}
