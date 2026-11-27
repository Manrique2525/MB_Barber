<?php

namespace App\Providers;

use App\Auth\PlatformDatabaseSessionHandler;
use App\Support\Platform\DatabasePlatformSessionPayloadReader;
use App\Support\Platform\PlatformSessionPayloadReader;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

final class PlatformServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/platform.php', 'platform');

        $this->app->singleton(PlatformSessionPayloadReader::class, fn (): PlatformSessionPayloadReader => new DatabasePlatformSessionPayloadReader);

        $this->app->singleton('platform.session.store', function (Application $app): Store {
            $config = $app['config']->get('platform.session', []);
            $connection = $app['db']->connection($config['connection'] ?: null);
            $handler = new PlatformDatabaseSessionHandler(
                $connection,
                (string) $config['table'],
                (int) $config['lifetime'],
                $app,
            );

            return new Store(
                (string) $config['cookie'],
                $handler,
                null,
                (string) $config['serialization'],
            );
        });
    }

    public function boot(): void
    {
        Auth::extend('platform-session', function (Application $app, string $name, array $config): SessionGuard {
            $guard = new SessionGuard(
                $name,
                $this->createUserProvider($config['provider'] ?? null),
                $app->make('platform.session.store'),
                $app['request'],
            );

            $guard->setDispatcher($app['events']);
            $guard->setCookieJar($app['cookie']);
            $guard->setRequest($app->refresh('request', $guard, 'setRequest'));

            return $guard;
        });
    }
}
