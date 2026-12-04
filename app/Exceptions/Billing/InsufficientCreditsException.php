<?php

namespace App\Exceptions\Billing;

use App\Enums\BillableAction;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InsufficientCreditsException extends Exception
{
    public function __construct(
        public readonly BillableAction $action,
        public readonly int $requiredCredits,
        public readonly int $availableCredits,
    ) {
        parent::__construct("You need {$requiredCredits} story credits to {$action->label()}.");
    }

    /**
     * Render the exception as a 402 Payment Required response.
     */
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'message' => $this->getMessage(),
                'code' => 'insufficient_credits',
                'action' => $this->action->value,
                'required_credits' => $this->requiredCredits,
                'available_credits' => $this->availableCredits,
                'billing_url' => route('billing.show'),
            ], 402);
        }

        return redirect()->route('billing.show')->with('error', $this->getMessage());
    }
}
