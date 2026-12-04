<?php

namespace App\Models;

use App\Models\Concerns\RecordsDatalog;
use Illuminate\Database\Eloquent\Model;

class MailAccountMeta extends Model
{
    use RecordsDatalog;

    protected $table = 'rivo_mail_account_meta';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function mailUser()
    {
        return $this->belongsTo(MailUser::class, 'mail_user_id', 'mailuser_id');
    }
}
