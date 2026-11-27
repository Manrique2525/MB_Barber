<?php

namespace App\Support\Platform;

use Illuminate\Session\Store;

final class PlatformSessionPayloadStore extends Store
{
    public function readPersistedPayload(): array
    {
        return $this->readFromHandler();
    }
}
