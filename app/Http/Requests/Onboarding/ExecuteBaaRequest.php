<?php

declare(strict_types=1);

namespace App\Http\Requests\Onboarding;

use App\Models\BaaExecution;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ExecuteBaaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', BaaExecution::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'legal_entity_name' => ['required', 'string', 'min:2', 'max:255'],
            'business_address' => ['required', 'string', 'min:5', 'max:1000'],
            'signer_name' => ['required', 'string', 'min:2', 'max:255'],
            'signer_title' => ['required', 'string', 'min:2', 'max:255'],
            'typed_signature' => ['required', 'string', 'min:2', 'max:255'],
            'esign_consent_accepted' => ['accepted'],
            'authority_attested' => ['accepted'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $signerName = $this->input('signer_name');
                $typedSignature = $this->input('typed_signature');

                if (! is_string($signerName) || ! is_string($typedSignature)) {
                    return;
                }

                if (mb_strtolower(trim($typedSignature)) !== mb_strtolower(trim($signerName))) {
                    $validator->errors()->add(
                        'typed_signature',
                        'Typed signature must match the Authorized Signer Full Name.',
                    );
                }
            },
        ];
    }
}
