<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     * @param  string[] ...$roles
     * @return Response
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (empty(Session::get('user_id'))) {
            return redirect()->route('login');
        }

        $hak = Session::get('hak');
        if (!in_array($hak, $roles, true)) {
            if ($hak === 'Petugas') {
                return redirect()->route('petugas.reports');
            }

            return redirect()->route('home');
        }

        return $next($request);
    }
}
