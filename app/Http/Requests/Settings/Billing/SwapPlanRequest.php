<?php

namespace App\Http\Requests\Settings\Billing;

use App\Services\Billing\CheckoutService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SwapPlanRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'plan' => ['required', 'string', Rule::in(array_keys(config('billing.plans', [])))],
        ];
    }

    /**
     * Ensure there is an active subscription to change.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (app(CheckoutService::class)->activeSubscription($this->user()) === null) {
                    $validator->errors()->add('plan', 'You do not have an active plan to change.');
                }
            },
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'plan.required' => 'Please choose a plan.',
            'plan.in' => 'That plan is not available.',
        ];
    }
}
