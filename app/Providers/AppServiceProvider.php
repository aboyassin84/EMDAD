<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Permissions\PermissionRegistry;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::before(function ($user, $ability) {
            if (! $user instanceof User) {
                return null;
            }

            return app(PermissionRegistry::class)->check($user, $ability);
        });

        App::setLocale(config('app.locale'));
        Schema::defaultStringLength(191);
        Blade::directive('money', function ($expression) {
            return "<?php echo \\App\\Support\\Money::format($expression); ?>";
        });
    }
}
