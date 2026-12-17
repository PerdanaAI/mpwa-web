<?php

namespace App\Providers;

use App\Services\PaymentGatewayRegistry;
use App\Services\PluginManager;
use App\Services\PluginNavRegistry;
use App\Services\UpdateCheckService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\RequestInterface;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PluginNavRegistry::class, fn() => new PluginNavRegistry());
        $this->app->singleton(PaymentGatewayRegistry::class, fn() => new PaymentGatewayRegistry());
        $this->app->singleton(PluginManager::class, fn() => new PluginManager());
        $this->app->singleton(UpdateCheckService::class, fn() => new UpdateCheckService());
    }

    public function boot(): void
    {
        Http::globalRequestMiddleware(function (RequestInterface $request) {
            if (!$request->hasHeader('X-MPWA-Key') && is_node_request($request->getUri())) {
                return $request->withHeader('X-MPWA-Key', node_secret());
            }

            return $request;
        });

        Paginator::useBootstrap();
        Model::preventLazyLoading(true);

        $this->app->make(PluginManager::class)->bootEnabled();
    }
}
