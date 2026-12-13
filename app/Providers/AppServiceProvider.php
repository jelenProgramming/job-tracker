<?php

namespace App\Providers;

use App\Models\Application;
use App\Models\Company;
use App\Policies\ApplicationPolicy;
use App\Policies\CompanyPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Laravel would find these by name anyway, I register them so it's obvious where the rules live
        Gate::policy(Application::class, ApplicationPolicy::class);
        Gate::policy(Company::class, CompanyPolicy::class);
    }
}
