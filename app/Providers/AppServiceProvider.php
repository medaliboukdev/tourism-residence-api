<?php

namespace App\Providers;

use App\Documentation\ErreursCatalogue;
use App\Models\Hebergement;
use App\Models\Residence;
use App\Observers\CatalogueObserver;
use Dedoc\Scramble\Scramble;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        Residence::observe(CatalogueObserver::class);
        Hebergement::observe(CatalogueObserver::class);

        Scramble::configure()->withOperationTransformers(ErreursCatalogue::class);

        RateLimiter::for('catalogue', static fn (Request $request): Limit => Limit::perMinute(60)->by($request->ip()));
    }
}
