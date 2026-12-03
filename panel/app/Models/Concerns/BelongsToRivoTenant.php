<?php

namespace App\Models\Concerns;

use App\Models\IspconfigUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Enforces ISPConfig multi-tenant isolation via sys_groupid on every Eloquent query
 * and stamps default ownership columns (sys_userid, sys_groupid, sys_perm_*) on creation.
 */
trait BelongsToIspconfigTenant
{
    public static function bootBelongsToIspconfigTenant(): void
    {
        static::addGlobalScope('ispconfig_tenant', function (Builder $builder): void {
            $user = Auth::user();

            if (! $user instanceof IspconfigUser || $user->isAdmin()) {
                return;
            }

            $groupIds = $user->accessibleGroupIds();
            $column = $builder->getModel()->getTable() . '.sys_groupid';

            if (empty($groupIds)) {
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->whereIn($column, $groupIds);
        });

        static::creating(function (Model $model): void {
            $user = Auth::user();

            if (! $user instanceof IspconfigUser) {
                return;
            }

            if (empty($model->sys_userid)) {
                $model->sys_userid = (int) $user->userid;
            }

            if (empty($model->sys_groupid)) {
                $model->sys_groupid = (int) ($user->default_group ?: 1);
            }

            if (! isset($model->sys_perm_user) || $model->sys_perm_user === '') {
                $model->sys_perm_user = 'riud';
            }

            if (! isset($model->sys_perm_group) || $model->sys_perm_group === '') {
                $model->sys_perm_group = 'riud';
            }

            if (! isset($model->sys_perm_other)) {
                $model->sys_perm_other = '';
            }
        });
    }
}
