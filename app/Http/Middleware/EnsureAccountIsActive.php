<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAktif()) {
            $user?->currentAccessToken()?->delete();

            return response()->json([
                'success' => false,
                'message' => 'Akun Anda tidak aktif atau telah dinonaktifkan oleh Administrator.',
                'data' => null,
            ], 403);
        }

        return $next($request);
    }
}
