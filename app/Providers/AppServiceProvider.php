<?php

namespace App\Providers;

use App\Models\Lot;
use App\Models\Role;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/helpers.php');
    }

    public function boot(): void
    {
        foreach ([...Role::abilities(), 'admin', 'view_money', 'certificados'] as $area) {
            Gate::define($area, fn (User $user) => $user->allows($area));
        }
        // La ficha y las fotos las diligencia el caficultor en sus propios lotes, hasta que la compra se aprueba.
        $own = fn (User $user, Lot $lot) => $user->producer_id && (int) $lot->producer_id === (int) $user->producer_id;
        Gate::define('editSheet', fn (User $user, Lot $lot) => $user->isGrower() ? $own($user, $lot) && $lot->status !== 'anulado' && ! $lot->purchase() : $user->allows('sheet'));
        // El cliente solo ve lotes que van en algún embarque.
        Gate::define('viewLot', fn (User $user, Lot $lot) => $user->role === 'cliente' ? (bool) $lot->shipment_id : ($user->isGrower() ? $own($user, $lot) : $user->allows('lotes.ver')));
        Paginator::defaultView('partials.pagination');
        // Detrás del proxy del servidor las direcciones deben salir con https, o el navegador bloquea estilos y scripts.
        if ($this->app->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
