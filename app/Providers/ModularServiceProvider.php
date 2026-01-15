<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;

class ModularServiceProvider extends ServiceProvider
{
    /**
     * Register services
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services
     */

    
    public function boot(): void
    {
        $modulesPath = app_path('Modules');

        if (File::exists($modulesPath)) {
            $modules = File::directories($modulesPath);

            foreach ($modules as $module) {
                // 1. LOAD ROUTES
                // correctly points to /Routes/api.php
                if (File::exists($module . '/Routes/api.php')) {
                    Route::middleware('api')
                        ->prefix('api')
                        ->group($module . '/Routes/api.php');
                }

                // 2. LOAD MIGRATIONS
                // Make sure this ONLY points to the '/Migrations' folder
                // ERROR CAUSE: Previously, this might have pointed to '/Routes' or '$module'
                if (File::exists($module . '/Migrations')) {
                    $this->loadMigrationsFrom($module . '/Migrations');
                }
            }
        }
    }
}


