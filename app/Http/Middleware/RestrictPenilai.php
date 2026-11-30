<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RestrictPenilai
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = Auth::guard('admin')->user();

        if (! $user || $user->role !== 'penilai') {
            return $next($request);
        }

        $allowed = $request->routeIs('kpi.*')
            || $request->routeIs('logout')
            || $request->routeIs('setting.profile');

        if ($allowed) {
            return $next($request);
        }

        if ($request->isMethod('GET')) {
            return redirect()->route('kpi.index');
        }

        abort(403, 'Akses ditolak untuk akun penilai.');
    }
}
