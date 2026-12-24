<?php

namespace App\Http\Requests\Seller;

use App\Enums\EnquiryStatus;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class EnquiryReplyRequest extends FormRequest
{
    /**
     * Only the seller of the listing may answer.
     */
    public function authorize(): Response
    {
        return Gate::inspect('reply', $this->route('enquiry'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(EnquiryStatus::class)->only([EnquiryStatus::Accepted, EnquiryStatus::Declined])],
        ];
    }
}
