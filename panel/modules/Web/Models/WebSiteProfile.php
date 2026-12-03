<?php

namespace RivoCP\Web\Models;

use App\Models\Concerns\BelongsToIspconfigTenant;
use App\Models\Concerns\RecordsDatalog;
use App\Models\WebDomain;
use Illuminate\Database\Eloquent\Model;
use RivoCP\Certificates\Models\Certificate;

class WebSiteProfile extends Model
{
    use BelongsToIspconfigTenant;
    use RecordsDatalog;

    protected $table = 'rivo_web_site_profiles';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function webDomain()
    {
        return $this->belongsTo(WebDomain::class, 'web_domain_id', 'domain_id');
    }

    public function certificate()
    {
        return $this->belongsTo(Certificate::class, 'certificate_id', 'id');
    }
}
