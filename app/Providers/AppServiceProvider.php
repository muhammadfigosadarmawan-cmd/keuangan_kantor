<?php

namespace App\Providers;

use App\Support\UserDisplayFormatter;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        if (config('app.env') === 'production') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        \Illuminate\Pagination\Paginator::defaultView('pagination.app');
        Blade::directive('money', function ($expression) {
            return "<?php echo e(app(" . UserDisplayFormatter::class . "::class)->money($expression)); ?>";
        });

        Blade::directive('moneyvalue', function ($expression) {
            return "<?php echo e(app(" . UserDisplayFormatter::class . "::class)->moneyValue($expression)); ?>";
        });

        Blade::directive('userDate', function ($expression) {
            return "<?php echo e(app(" . UserDisplayFormatter::class . "::class)->date($expression)); ?>";
        });
    }
}
