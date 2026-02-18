<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    protected function redirectTo(Request $request): ?string
    {
        if (! $request->expectsJson()) {

            // Si on est sur une route admin
            if ($request->is('admin/*')) {
                return route('admin.auth.login');
            }

            // Sinon route client
            return route('auth.login');
        }

        return null;
    }
}
