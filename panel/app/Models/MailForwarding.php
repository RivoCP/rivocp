<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class MailForwarding extends Model
{
    use RecordsDatalog;

    protected $table = 'mail_forwarding';

    protected $primaryKey = 'forwarding_id';

    public $timestamps = false;

    protected $guarded = ['forwarding_id'];
}
