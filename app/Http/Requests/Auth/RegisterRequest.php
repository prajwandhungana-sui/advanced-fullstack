<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use App\Models\City;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'role' => ['required', Rule::enum(UserRole::class)->only(UserRole::selfAssignable())],
            'phone' => ['nullable', 'required_if:role,'.UserRole::Seller->value, 'string', 'regex:/^9[678]\d{8}$/'],
            'city_id' => ['required', 'integer', Rule::exists(City::class, 'id')],
            'password' => ['required', 'string', 'confirmed', 'max:72', Password::min(8)->letters()->numbers()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.required' => 'Choose whether you want to buy or sell.',
            'role.enum' => 'Choose whether you want to buy or sell.',
            'phone.required_if' => 'Sellers need a mobile number.',
            'phone.regex' => 'Enter a 10-digit Nepali mobile number, such as 9812345678.',
            'city_id.required' => 'Choose your city.',
            'city_id.exists' => 'Choose a city from the list.',
            'email.unique' => 'An account with this email already exists.',
        ];
    }

    /**
     * Store emails in lowercase, and accept phone numbers typed with spaces,
     * dashes or the +977 country code.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => $this->string('email')->lower()->toString()]);
        }

        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => $this->string('phone')->replaceMatches('/[\s-]+/', '')->replaceMatches('/^\+977/', '')->toString()]);
        }
    }
}
