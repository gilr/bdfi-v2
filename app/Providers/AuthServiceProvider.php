<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        // GILLES :  invoked automatically in V10 - can be removed
        // $this->registerPolicies();

        // Actions de groupe Filament (pas de contrôle fiche par fiche) : sans méthode deleteAny / restoreAny /
        // forceDeleteAny dans la policy, Filament les autoriserait à tous. Actions de groupe réservées au sysadmin.
        Gate::before(fn (User $user, string $ability) => match ($ability) {
            'deleteAny', 'restoreAny', 'forceDeleteAny' => $user->hasSysAdminRole(),
            default                                     => null,
        });
    }
}
