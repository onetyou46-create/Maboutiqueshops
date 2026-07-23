<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    /**
     * IMPORTANT: API ONLY MODE
     */
    protected function redirectTo($request)
    {
        // NE JAMAIS REDIRIGER VERS login (API)
        return null;
    }
}