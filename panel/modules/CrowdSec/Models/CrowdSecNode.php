<?php

namespace RivoCP\CrowdSec\Models;

use App\Models\Server;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class CrowdSecNode extends Model
{
    protected $table = 'rivo_crowdsec_nodes';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['bouncer_api_key_enc'];

    public function server()
    {
        return $this->belongsTo(Server::class, 'server_id', 'server_id');
    }

    public function setPlainApiKey(string $key): void
    {
        $this->bouncer_api_key_enc = $key !== '' ? Crypt::encryptString($key) : null;
    }

    public function decryptedApiKey(): string
    {
        if (empty($this->bouncer_api_key_enc)) {
            return '';
        }

        try {
            return Crypt::decryptString((string) $this->bouncer_api_key_enc);
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * @return array<int, string>
     */
    public function collectionList(): array
    {
        if (empty($this->collections)) {
            return ['crowdsecurity/linux', 'crowdsecurity/sshd'];
        }

        return array_values(array_unique(array_filter(array_map(
            'trim',
            preg_split('/[\s,;]+/', (string) $this->collections) ?: []
        ))));
    }
}
