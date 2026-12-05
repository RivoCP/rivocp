<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRivoTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;
use RivoCP\Mail\Models\MailDomainSecurity;

class MailDomain extends Model
{
    use BelongsToRivoTenant;
    use RecordsDatalog;
    protected $table = 'mail_domain';

    protected $primaryKey = 'domain_id';

    public $timestamps = false;

    protected $guarded = ['domain_id'];

    public function security()
    {
        return $this->hasOne(MailDomainSecurity::class, 'mail_domain_id', 'domain_id');
    }
}
