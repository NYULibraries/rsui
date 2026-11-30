<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class PasswordUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * The minimum length mirrors RSBE's AUTHN_PASSWORD_MIN_LENGTH so users get
     * feedback before the request is sent upstream.
     *
     * @return array<string, Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', Password::min(self::minLength()), 'confirmed'],
            'password_confirmation' => ['required', 'string'],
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
            'password.confirmed' => 'The password confirmation does not match.',
        ];
    }

    public static function minLength(): int
    {
        return (int) config('services.rs.v1.password_min_length', 15);
    }
}
