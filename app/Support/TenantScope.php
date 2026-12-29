<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (Tenant::bypassing()) {
            return;
        }

        $id = Tenant::id();
        if ($id !== null) {
            $builder->where($model->getTable().'.company_id', $id);

            return;
        }

        // Les commandes artisan (purge, rappels, seeders) travaillent sur toutes les entreprises.
        if (app()->runningInConsole()) {
            return;
        }

        // Requête web sans contexte d'entreprise : on ne renvoie rien plutôt que tout.
        $builder->whereRaw('1 = 0');
    }
}
