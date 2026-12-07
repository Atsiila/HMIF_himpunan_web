<?php

namespace App\Providers;

use App\Models\Setting;
use App\Support\Permissions;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Laravel 12 mencetak pagination dengan view Tailwind; tanpa Tailwind CSS,
        // tautan & ikon chevron tampil tanpa ukuran sehingga tombol Prev/Next membesar.
        Paginator::useBootstrapFive();

        $this->registerGates();
        $this->registerBladeDirectives();
    }

    /**
     * Every permission slug becomes a Gate ability, so @can('finance.view') and
     * Gate::authorize() work identically to the route middleware.
     */
    private function registerGates(): void
    {
        Gate::before(function ($user, $ability) {
            return $user->isSuperAdmin() ? true : null;
        });

        foreach (Permissions::all() as $slug) {
            Gate::define($slug, fn ($user) => $user->hasPermission($slug));
        }
    }

    private function shareSiteSettings(): void
    {
        View::composer(['layouts.public', 'layouts.admin', 'layouts.member', 'layouts.auth', 'partials.*'], function ($view) {
            $view->with('site', Setting::cachedAll());
        });
    }

    private function registerBladeDirectives(): void
    {
        Blade::if('permission', function (string $slug) {
            return auth()->check() && auth()->user()->hasPermission($slug);
        });

        Blade::directive('setting', fn ($expression) => "<?php echo e(\App\Models\Setting::get($expression, '')); ?>");
    }
}
