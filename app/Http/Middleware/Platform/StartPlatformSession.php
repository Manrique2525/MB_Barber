<?php

namespace App\Http\Middleware\Platform;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

final class StartPlatformSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $session = app('platform.session.store');
        $config = config('platform.session', []);

        $session->setId($request->cookies->get((string) $config['cookie']));
        $session->flush();
        $session->setRequestOnHandler($request);
        $session->start();

        $request->setLaravelSession($session);

        $lottery = (array) $config['lottery'];
        if (count($lottery) === 2 && random_int(1, (int) $lottery[1]) <= (int) $lottery[0]) {
            $session->getHandler()->gc((int) $config['lifetime'] * 60);
        }

        $response = $next($request);

        $response->headers->setCookie(new Cookie(
            (string) $config['cookie'],
            $session->getId(),
            time() + ((int) $config['lifetime'] * 60),
            (string) $config['path'],
            $config['domain'],
            (bool) $config['secure'],
            (bool) $config['http_only'],
            false,
            $config['same_site'],
            (bool) $config['partitioned'],
        ));

        if (! $request->isPrecognitive()) {
            $session->save();
        }

        return $response;
    }
}
