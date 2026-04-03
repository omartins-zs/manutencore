<?php

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::creating(function (Model $model): void {
            $companyId = app(TenantContext::class)->companyId();

            if ($companyId !== null && $model->getAttribute('company_id') === null) {
                $model->setAttribute('company_id', $companyId);
            }
        });

        static::addGlobalScope('company', function (Builder $builder): void {
            $companyId = app(TenantContext::class)->companyId();

            if ($companyId) {
                $builder->where($builder->qualifyColumn('company_id'), $companyId);
            }
        });
    }
}
