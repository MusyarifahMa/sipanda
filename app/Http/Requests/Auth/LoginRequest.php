<?php

namespace App\Http\Requests\Auth;

use App\Services\Auth\AccountAccess;
use App\Services\Auth\AuthenticationActivityLogger;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    protected $redirectRoute = 'login';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Discard extra form keys (including role/active/remember). CSRF already checked.
        $this->replace($this->only(['email', 'password']));
        if (is_string($this->input('email'))) {
            $this->merge(['email' => AccountAccess::normalizeEmail($this->input('email'))]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'email:rfc', 'max:255'],
            'password' => ['bail', 'required', 'string', 'max:72', function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('Kata sandi tidak valid.');
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            'email.*' => 'Masukkan email perusahaan yang valid.',
            'password.*' => 'Masukkan kata sandi yang valid.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        app(AuthenticationActivityLogger::class)->failure('invalid_input');

        parent::failedValidation($validator);
    }
}
