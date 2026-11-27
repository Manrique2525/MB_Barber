<?php

namespace App\Support\Platform;

use App\Auth\PlatformDatabaseSessionHandler;

final class DatabasePlatformSessionPayloadReader implements PlatformSessionPayloadReader
{
    public function read(string $sessionId): array
    {
        $config = config('platform.session', []);
        $connectionName = $config['connection'] ?? null;
        $connection = app('db')->connection(
            is_string($connectionName) && $connectionName !== '' ? $connectionName : null
        );
        $handler = new PlatformDatabaseSessionHandler(
            $connection,
            (string) $config['table'],
            (int) $config['lifetime'],
            app(),
        );
        $store = new PlatformSessionPayloadStore(
            (string) $config['cookie'],
            $handler,
            $sessionId,
            (string) $config['serialization'],
        );

        return $store->readPersistedPayload();
    }
}
