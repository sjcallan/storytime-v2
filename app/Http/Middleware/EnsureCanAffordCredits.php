<?php

namespace App\Http\Middleware;

use App\Enums\BillableAction;
use App\Services\Billing\CreditGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCanAffordCredits
{
    public function __construct(protected CreditGate $creditGate) {}

    /**
     * Block the request when the user cannot afford the action's estimated credits.
     *
     * Usage: ->middleware('credits:chapter_generation')
     */
    public function handle(Request $request, Closure $next, string $action): Response
    {
        $user = $request->user();

        if ($user !== null) {
            $this->creditGate->ensureCanAfford($user, BillableAction::from($action));
        }

        return $next($request);
    }
}
