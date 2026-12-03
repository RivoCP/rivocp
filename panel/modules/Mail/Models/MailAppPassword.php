<?php

namespace RivoCP\Mail\Models;

use App\Models\Concerns\BelongsToIspconfigTenant;
use App\Models\MailUser;
use Illuminate\Database\Eloquent\Model;

class MailAppPassword extends Model
{
    use BelongsToIspconfigTenant;

    protected $table = 'rivo_mail_app_passwords';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['password_hash'];

    public function mailUser()
    {
        return $this->belongsTo(MailUser::class, 'mailuser_id', 'mailuser_id');
    }
}
