<?php

namespace RivoCP\Mail\Models;

use App\Models\Concerns\BelongsToIspconfigTenant;
use App\Models\Concerns\RecordsDatalog;
use App\Models\MailDomain;
use Illuminate\Database\Eloquent\Model;
use RivoCP\Certificates\Models\Certificate;

class MailDomainSecurity extends Model
{
    use BelongsToIspconfigTenant;
    use RecordsDatalog;

    protected $table = 'rivo_mail_domain_security';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function mailDomain()
    {
        return $this->belongsTo(MailDomain::class, 'mail_domain_id', 'domain_id');
    }

    public function certificate()
    {
        return $this->belongsTo(Certificate::class, 'certificate_id', 'id');
    }
}
