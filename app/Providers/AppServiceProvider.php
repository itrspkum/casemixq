<?php

namespace App\Providers;

use App\Models\CasemixImport;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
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
        Paginator::useBootstrap();

        View::composer('layouts.app', function ($view): void {
            if (! Auth::check()) {
                return;
            }

            try {
                $view->with('activeTxtBundle', CasemixImport::activeModuleStats());
            } catch (\Throwable $e) {
                $view->with('activeTxtBundle', [
                    'imports' => collect(),
                    'total_claims' => 0,
                ]);
            }
        });
    }
}
