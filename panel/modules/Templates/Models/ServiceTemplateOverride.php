<?php

namespace RivoCP\Templates\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceTemplateOverride extends Model
{
    protected $table = 'rivo_service_template_overrides';

    protected $fillable = [
        'server_id',
        'template_name',
        'category',
        'content',
        'previous_content',
        'status',
        'last_error',
        'updated_by',
    ];
}
