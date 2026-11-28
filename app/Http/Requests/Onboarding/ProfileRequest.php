<?php

namespace App\Http\Requests\Onboarding;

use Illuminate\Foundation\Http\FormRequest;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => preg_replace('/\s+/', ' ', trim((string) $this->input('name'))),
            'mobile' => substr(preg_replace('/\D/', '', (string) $this->input('mobile')), -10),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:150', "regex:/^[\pL .'-]+$/u"],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'dob' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now()->subYears(18)->toDateString(), 'after:1900-01-01'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'Name may contain letters, spaces, dots, hyphens and apostrophes only.',
            'mobile.regex' => 'Please enter a valid 10-digit Indian mobile number.',
            'dob.before_or_equal' => 'You must be at least 18 years old to subscribe.',
        ];
    }
}
