<?php

namespace App\Http\Requests\Onboarding;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class KycRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['pan' => User::normalizePan((string) $this->input('pan'))]);
    }

    public function rules(): array
    {
        return [
            'pan' => [
                'required',
                'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/',
                function (string $attribute, mixed $value, Closure $fail) {
                    $taken = User::where('pan_hash', User::hashPan((string) $value))
                        ->whereKeyNot($this->user()->id)
                        ->exists();
                    if ($taken) {
                        $fail('This PAN is already registered with another account. Please contact us if you need help.');
                    }
                },
            ],
            'name_matches_pan' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'pan.regex' => 'Enter a valid 10-character PAN, e.g. ABCDE1234F.',
            'name_matches_pan.accepted' => 'Please confirm that your name matches your PAN.',
        ];
    }
}
