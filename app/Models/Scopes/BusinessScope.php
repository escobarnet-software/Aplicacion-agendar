<?php

namespace App\Models\Scopes;

use App\Support\CurrentBusiness;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Filtra automáticamente por negocio.
 *
 * Orden de resolución:
 *  1. Negocio activo (panel, página pública, job).
 *  2. Usuario autenticado que pertenece a un negocio.
 *  3. Súper administrador o consola sin negocio activo: sin filtro.
 */
class BusinessScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $businessId = static::resolveBusinessId();

        if ($businessId === false) {
            return;
        }

        $builder->where($model->qualifyColumn('business_id'), $businessId);
    }

    /**
     * @return int|false false = no filtrar
     */
    public static function resolveBusinessId(): int|false
    {
        $current = app(CurrentBusiness::class)->id();

        if ($current !== null) {
            return $current;
        }

        // Siempre la sesión del panel (guard web); la de clientes no cuenta aquí.
        $user = Auth::guard('web')->user();

        if ($user !== null && ! $user->isSuperAdmin()) {
            // Un usuario sin negocio no ve nada (id imposible).
            return $user->business_id ?? 0;
        }

        return false;
    }
}
