<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRivoTenant;
use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class MailAllowedSender extends Model
{
    use BelongsToRivoTenant;
    use RecordsDatalog;

    protected $table = 'rivo_mail_allowed_senders';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function server()
    {
        return $this->belongsTo(Server::class, 'server_id', 'server_id');
    }
}
