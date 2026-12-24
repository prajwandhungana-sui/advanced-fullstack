<?php

namespace App\Http\Requests\Buyer;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class EnquiryRequest extends FormRequest
{
    /**
     * The route limits this to buyers. They must also be able to see the
     * listing. A hidden one looks missing, as it does on its own page.
     */
    public function authorize(): Response
    {
        return Gate::inspect('view', $this->route('listing'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'message.required' => 'Write a message.',
        ];
    }

    /**
     * After a mistake, go back to the form and not to the top of the page.
     */
    protected function getRedirectUrl(): string
    {
        return route('listings.show', $this->route('listing')).'#enquiry';
    }
}
