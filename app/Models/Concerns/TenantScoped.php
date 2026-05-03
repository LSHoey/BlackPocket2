<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Project;

trait TenantScoped
{
    public static function bootTenantScoped()
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            $org = app()->bound('current_organization') ? app('current_organization') : null;
            if (! $org) {
                // No organization resolved, do not constrain (useful for artisan and consoles).
                return;
            }

            $model = $builder->getModel();

            // Models using this trait must declare: protected static $tenantColumn = 'organization_id' | 'project_id';
            if (! property_exists($model, 'tenantColumn')) {
                return;
            }

            $column = $model::$tenantColumn;

            if ($column === 'organization_id') {
                $builder->where($model->getTable() . '.organization_id', $org->id);
            } elseif ($column === 'project_id') {
                // constrain project-child models to projects that belong to this organization
                $projectIds = Project::where('organization_id', $org->id)->pluck('id')->toArray();
                $builder->whereIn($model->getTable() . '.project_id', $projectIds ?: [0]);
            }
        });
        return null;
    }
}
