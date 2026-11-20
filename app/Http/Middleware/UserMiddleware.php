<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UserMiddleware
{

    public function handle(Request $request, Closure $next): Response
    {
        if(auth()->check() && in_array(auth()->user()->role, ['user', 'admin'])){
        return $next($request);
        }
          return redirect()
            ->route('register.form')
            ->with('Error', 'Unauthorized access!');
    }
}
