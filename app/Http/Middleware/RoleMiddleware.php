<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login')->with('swal', [
                'title' => 'Perhatian!',
                'text' => 'Silakan login terlebih dahulu!',
                'icon' => 'warning',
            ]);
        }

        if (! $user->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('swal', [
                'title' => 'Upsss!',
                'text' => 'Akun Anda tidak aktif.',
                'icon' => 'error',
            ]);
        }

        if (! empty($roles) && ! in_array($user->role, $roles, true)) {
            return redirect()->route('blocked');
        }

        return $next($request);
    }
}
