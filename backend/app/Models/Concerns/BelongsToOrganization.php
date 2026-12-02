<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToOrganization
{
    protected static function bootBelongsToOrganization(): void
    {
        // In lettura: aggiunge sempre WHERE organization_id = <utente loggato>
        static::addGlobalScope('organization', function (Builder $query) {
            if ($user = auth()->user()) {
                $query->where(
                    $query->getModel()->getTable() . '.organization_id',
                    $user->organization_id
                );
            }
        });

        // In creazione: imposta l'organizzazione dell'utente loggato
        static::creating(function (Model $model) {
            if (! $model->organization_id && auth()->check()) {
                $model->organization_id = auth()->user()->organization_id;
            }
        });
    }
}