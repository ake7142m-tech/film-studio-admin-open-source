<?php

use Illuminate\Support\Facades\Route;

if (! function_exists('route_path')) {
    /** Generate a root-relative route URL, safe behind preview/deployment proxies. */
    function route_path(string $name, mixed $parameters = []): string
    {
        return Route::has($name) ? route($name, $parameters, false) : '/';
    }
}
