<?php

declare(strict_types=1);

namespace App\Http\Requests\Onboarding;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProfileRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:255'],
            'theme' => ['required', Rule::in(['luxury-dark', 'luxury-light', 'clinical'])],
            'brand_primary' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'locale' => ['required', Rule::in(['en', 'es'])],
            'phone' => ['nullable', 'string', 'max:30'],
            'booking_url' => ['nullable', 'url', 'max:500'],
        ];
    }
}
