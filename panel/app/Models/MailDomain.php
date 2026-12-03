<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailDomain extends Model
{
    protected $table = 'mail_domain';

    protected $primaryKey = 'domain_id';

    public $timestamps = false;

    protected $guarded = ['domain_id'];
}
