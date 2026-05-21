<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Console\ClientCommand;
use Laravel\Passport\Console\InstallCommand;
use Laravel\Passport\Console\KeysCommand;
use App\Extensions\AiFashion\System\Runtime\CopilotRuntimeService;
use App\Extensions\AiFashion\System\Runtime\IntentParser;
use App\Extensions\AiFashion\System\Runtime\ToolRouter;
use App\Extensions\AiFashion\System\Runtime\RuntimePublisher;
use App\Extensions\AiFashion\System\Runtime\RuntimeEventQueue;
use App\Extensions\AiFashion\System\Runtime\WorkflowEngine;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // Register AI Runtime services
        $this->registerAiFashionRuntime();
    }

    /**
     * Register AI Fashion Runtime services for the service container.
     */
    protected function registerAiFashionRuntime()
    {
        // Register singleton RuntimeEventQueue
        $this->app->singleton(RuntimeEventQueue::class, function () {
            return new RuntimeEventQueue('runtime_events');
        });

        // Register singleton RuntimePublisher
        $this->app->singleton(RuntimePublisher::class, function ($app) {
            return new RuntimePublisher($app->make(RuntimeEventQueue::class));
        });

        // Register IntentParser
        $this->app->bind(IntentParser::class, function () {
            return new IntentParser();
        });

        // Register ToolRouter
        $this->app->bind(ToolRouter::class, function () {
            return new ToolRouter();
        });

        // Register WorkflowEngine
        $this->app->bind(WorkflowEngine::class, function () {
            return new WorkflowEngine();
        });

        // Register CopilotRuntimeService
        $this->app->bind(CopilotRuntimeService::class, function ($app) {
            return new CopilotRuntimeService(
                $app->make(IntentParser::class),
                $app->make(ToolRouter::class),
                $app->make(RuntimePublisher::class),
                $app->make(WorkflowEngine::class)
            );
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {

        Schema::defaultStringLength(191);

        /* ADD THIS LINES */
        $this->commands([
            InstallCommand::class,
            ClientCommand::class,
            KeysCommand::class,
        ]);

        View::composer('*', function ($view) {
            $excluded = [
                'api',
                'setup',
                'update',
                'password',
                'online_store',
            ];

            $firstSegment = Request::segment(1); // Get the first segment of the URL

            if (! in_array($firstSegment, $excluded)) {
                $view->with('app_settings', Setting::first());
                $view->with('categories', \App\Models\Category::with('subcategories')->orderBy('name')->get());
            }
        });

        // Set the default guard to 'store' for all 'store/*' routes
        $this->app['router']->matched(function (\Illuminate\Routing\Events\RouteMatched $event) {
            if ($event->route->action['middleware'] === 'auth.store') {
                Auth::shouldUse('store');
            }
        });
    }
}
