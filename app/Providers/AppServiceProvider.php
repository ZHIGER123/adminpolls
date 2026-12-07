<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('manage-system', fn (User $user): bool => $user->isAdministrator());
        Gate::define('view-polls', fn (User $user): bool => in_array($user->role, [User::ROLE_ADMIN, User::ROLE_ANALYST], true));
    }
}
