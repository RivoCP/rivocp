<?php

namespace RivoCP\Certificates\Models;

use App\Models\Concerns\BelongsToIspconfigTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    use BelongsToIspconfigTenant;
    use RecordsDatalog;

    protected $table = 'rivo_certificates';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    /**
     * All SAN domains as a clean array.
     *
     * @return array<int, string>
     */
    public function sanList(): array
    {
        if (empty($this->san_domains)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(
            'trim',
            preg_split('/[\s,;]+/', (string) $this->san_domains) ?: []
        ))));
    }

    /**
     * Services bound to this certificate (web, mail, ftp).
     *
     * @return array<int, string>
     */
    public function boundServices(): array
    {
        $services = [];
        if ($this->bind_web === 'y') {
            $services[] = 'web';
        }
        if ($this->bind_mail === 'y') {
            $services[] = 'mail';
        }
        if ($this->bind_ftp === 'y') {
            $services[] = 'ftp';
        }

        return $services;
    }
}
