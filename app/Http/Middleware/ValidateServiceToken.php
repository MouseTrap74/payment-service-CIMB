<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\RegistService;

class ValidateServiceToken
{
    protected $registService;

    public function __construct(RegistService $registService)
    {
        $this->registService = $registService;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->query('token') ?? $request->bearerToken() ?? session('api_token');

        if (!$token) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['message' => 'Unauthorized'], 401);
            }
            return redirect(config('services.regist.url') . '/login');
        }

        // Validate via RegistService
        $user = $this->registService->validateToken($token);

        if (!$user) {
            session()->forget(['api_token', 'user']);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['message' => 'Unauthorized'], 401);
            }
            return redirect(config('services.regist.url') . '/login')->with('error', 'Sesi telah habis, silakan login kembali.');
        }

        // Save token and user info to session
        session(['api_token' => $token, 'user' => $user]);

        return $next($request);
    }
}
