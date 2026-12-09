<?php

namespace App\Http\Middleware;

use App\LegalPack;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCurrentTermsAccepted
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->hasAcceptedCurrentTerms()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, LegalPack::gate());
        }

        return redirect()->route('desk.agreements');
    }
}
