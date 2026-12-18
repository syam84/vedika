<?php

namespace App\Providers;

use App\Support\TenantContext;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);

        // Demo default: Indian Standard Time (override with APP_TIMEZONE).
        $timezone = env('APP_TIMEZONE', 'Asia/Kolkata');
        config(['app.timezone' => $timezone]);
        date_default_timezone_set($timezone);
    }

    public function boot(): void
    {
        Blade::directive('inr', fn ($expression) => "<?php echo e(\\App\\Support\\Format::inr($expression)); ?>");
        Blade::directive('num', fn ($expression) => "<?php echo e(\\App\\Support\\Format::number($expression)); ?>");
    }
}
