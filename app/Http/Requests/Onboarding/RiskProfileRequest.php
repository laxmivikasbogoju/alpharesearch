<?php

namespace App\Http\Requests\Onboarding;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RiskProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $rules = ['answers' => ['required', 'array']];

        foreach (config('risk_profile.questions') as $key => $question) {
            $rules["answers.{$key}"] = ['required', 'string', Rule::in(array_keys($question['options']))];
        }

        $rules['declaration'] = ['accepted'];

        return $rules;
    }

    public function messages(): array
    {
        return [
            'answers.*.required' => 'Please answer this question.',
            'declaration.accepted' => 'Please confirm that your answers are true and complete.',
        ];
    }

    /** @return array<string, string> */
    public function answers(): array
    {
        return collect($this->validated('answers'))->only(array_keys(config('risk_profile.questions')))->all();
    }
}
