<?php

namespace App\Support\Platform;

interface PlatformSessionPayloadReader
{
    public function read(string $sessionId): array;
}
