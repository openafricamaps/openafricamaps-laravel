<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use OpenAfricaMaps\Laravel\View\Map;
use OpenAfricaMaps\Laravel\View\MapScript;

final class OamServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/openafricamaps.php', 'openafricamaps');

        $this->app->singleton(OamClient::class, static function (Application $app): OamClient {
            $config = $app->make(Config::class);
            $text = static fn (string $key): ?string => is_scalar($value = $config->get("openafricamaps.{$key}")) ? (string) $value : null;

            return new OamClient(
                $app->make(Http::class),
                baseUrl: $text('url') ?? '',
                apiKey: $text('key'),
                publicKey: $text('public_key'),
                timeout: (float) ($text('timeout') ?? 15),
                maxRetries: (int) ($text('max_retries') ?? 2),
                cache: $config->get('openafricamaps.cache.enabled')
                    ? $app->make(CacheFactory::class)->store($text('cache.store'))
                    : null,
                cacheTtl: (int) ($text('cache.ttl') ?? 3600),
                publicBaseUrl: $text('public_url'),
            );
        });
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'openafricamaps');
        Blade::component(Map::class, 'oam-map');
        Route::get('openafricamaps/map/{version}', MapScript::class)->name('openafricamaps.map-script');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/openafricamaps.php' => config_path('openafricamaps.php'),
            ], 'openafricamaps-config');
            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/openafricamaps'),
            ], 'openafricamaps-views');
            $this->publishes([
                __DIR__.'/../resources/dist' => public_path('vendor/openafricamaps'),
            ], 'openafricamaps-assets');
        }
    }
}
