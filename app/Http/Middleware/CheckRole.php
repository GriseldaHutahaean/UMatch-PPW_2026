<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        abort_unless($user !== null && $user->roles()->whereIn('nama_role', $roles)->exists(), 403);

        if ($user->status_akun !== 'aktif') {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akun Anda tidak aktif atau diblokir.'], 403);
            }

            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Akses dibatasi karena status akun Anda tidak aktif atau diblokir.']);
        }

        return $next($request);
    }
}
