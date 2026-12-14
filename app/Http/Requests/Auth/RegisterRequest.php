<?php

namespace App\Http\Requests\Auth;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('student_number')) {
            $normalized = preg_replace('/[\s-]+/', '', trim((string) $this->input('student_number')));
            $this->merge(['student_number' => $normalized]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $domainSetting = Setting::getValue('email_domain', ['domain' => 'cvsu.edu.ph']);
        $domain = strtolower((string) ($domainSetting['domain'] ?? 'cvsu.edu.ph'));

        return [
            'account_type' => ['required', 'in:student,staff'],
            'student_number' => ['nullable', 'required_if:account_type,student', 'string', 'max:32'],
            'student_type_code' => ['nullable', 'required_if:account_type,student', 'string', 'max:64'],
            'irregular_reason_code' => ['nullable', 'exclude_unless:account_type,student', 'required_if:student_type_code,irregular', 'string', 'max:64'],
            'employee_id' => ['nullable', 'required_if:account_type,staff', 'string', 'max:32', 'unique:users,employee_id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:users,email',
                function (string $attribute, mixed $value, \Closure $fail) use ($domain): void {
                    if (! str_ends_with(strtolower((string) $value), '@'.$domain)) {
                        $fail("Please use your official @{$domain} email address.");
                    }
                },
            ],
            'password' => ['required', 'confirmed', Password::min(8)],
            'agreed' => ['accepted'],
            'identity_declaration' => ['exclude_unless:account_type,student', 'accepted'],
            'consents.acceptable_use' => ['exclude_unless:account_type,staff', 'required_if:account_type,staff', 'accepted'],
            'consents.email_notifications' => ['nullable', 'boolean'],
            'consent_documents' => ['nullable', 'array'],
        ];
    }
}
