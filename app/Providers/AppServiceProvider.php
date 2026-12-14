<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // RNF07: 60 requests per minute per IP on every API route.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        // Slows down password guessing on the login endpoint.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(mb_strtolower((string) $request->input('login')).'|'.$request->ip()));

        // Web pages in Portuguese: /admin/categorias/criar instead of /create (#37, #38).
        Route::resourceVerbs(['create' => 'criar', 'edit' => 'editar']);

        // Só o utilizador reserva e consulta o histórico
        Gate::define('reservar', fn (User $user) => $user->hasRole(Role::Utilizador));

        // Gestão: reservas, empréstimos, manutenções
        Gate::define('gerir', fn (User $user) => $user->hasRole(Role::Gestor, Role::Administrador));

        // Categorias, equipamento, utilizadores
        Gate::define('administrar', fn (User $user) => $user->isAdmin());

        // O dono, o gestor ou o administrador
        Gate::define('aceder-reserva', fn (User $user, Reserva $reserva) => (int) $reserva->user_id === (int) $user->user_id
            || $user->hasRole(Role::Gestor, Role::Administrador));

        // Todos os 403 mantêm a mensagem em português
        Gate::defaultDenialResponse(Response::deny('Não tem permissão para aceder a este recurso.'));
    }
}
