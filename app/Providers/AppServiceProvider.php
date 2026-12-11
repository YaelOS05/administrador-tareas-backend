<?php

namespace App\Providers;

use App\Services\Impl\TaskServiceImpl;
use App\Services\TaskServiceI;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        /**Implementaciones de la interfaz e implementación de implements */
        $this->app->bind(TaskServiceI::class, TaskServiceImpl::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
