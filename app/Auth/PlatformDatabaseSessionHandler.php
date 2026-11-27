<?php

namespace App\Auth;

use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Facades\Auth;

final class PlatformDatabaseSessionHandler extends DatabaseSessionHandler
{
    protected function userId()
    {
        return Auth::guard('platform')->id();
    }
}
