<?php

declare(strict_types=1);

namespace App\Http\Requests\Onboarding;

use App\Facades\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProceduresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $tenant = TenantContext::get();
        $tenant->loadMissing('plan');
        $maxProcedures = $tenant->plan?->max_procedures;

        $proceduresRules = ['required', 'array', 'min:1'];
        if ($maxProcedures !== null) {
            $proceduresRules[] = 'max:'.(int) $maxProcedures;
        }

        return [
            'procedures_enabled' => $proceduresRules,
            'procedures_enabled.*' => ['string', 'exists:procedures,slug'],
            'lead_capture_position' => ['required', Rule::in(['beginning', 'end'])],
            'coordinator_emails' => ['nullable', 'array'],
            'coordinator_emails.*' => ['email'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'procedures_enabled.max' => 'Your current plan allows up to :max procedure(s). Upgrade your plan in Billing to enable more.',
        ];
    }
}
