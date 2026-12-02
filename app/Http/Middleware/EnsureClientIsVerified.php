<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** La app del cliente se usa cuando confirmó su teléfono y tiene su nombre completo. */
class EnsureClientIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $client = Auth::guard('client')->user();

        if ($client && ! $client->isVerified()) {
            return redirect()->route('client.verify');
        }

        if ($client && ! $client->hasFullName()) {
            return redirect()->route('client.complete-name');
        }

        return $next($request);
    }
}
