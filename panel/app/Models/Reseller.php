<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class Reseller extends Client
{
    protected static function booted(): void
    {
        static::addGlobalScope('resellers_only', function (Builder $builder): void {
            $builder->where('limit_client', '!=', 0);
        });
    }
}
