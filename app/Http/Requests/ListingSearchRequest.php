<?php

namespace App\Http\Requests;

use App\Enums\ListingType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListingSearchRequest extends FormRequest
{
    private const MAX_PRICE = 100000000000;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string'],
            'category' => ['nullable', 'string'],
            'type' => ['nullable', 'string', Rule::enum(ListingType::class)],
            'min_price' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_PRICE],
            'max_price' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_PRICE],
            'near' => ['nullable', 'string', 'regex:/^\d{1,2}(\.\d{1,7})?,\d{1,3}(\.\d{1,7})?$/D'],
        ];
    }

    /**
     * A search address can be shared or typed by hand, so a wrong value is
     * ignored instead of stopping the page.
     */
    protected function failedValidation(Validator $validator): void
    {
        //
    }

    /**
     * The filters that passed validation. If the lowest price is above the
     * highest, neither price is used.
     *
     * @return array{q: string, city: ?string, category: ?string, type: ?ListingType, min_price: ?int, max_price: ?int, near: ?array{float, float}}
     */
    public function filters(): array
    {
        $valid = $this->getValidatorInstance()->valid();
        $minPrice = isset($valid['min_price']) ? (int) $valid['min_price'] : null;
        $maxPrice = isset($valid['max_price']) ? (int) $valid['max_price'] : null;
        $usesPrices = ! $this->hasPricesTheWrongWayRound();

        return [
            'q' => trim($valid['q'] ?? ''),
            'city' => $valid['city'] ?? null,
            'category' => $valid['category'] ?? null,
            'type' => ListingType::tryFrom($valid['type'] ?? ''),
            'min_price' => $usesPrices ? $minPrice : null,
            'max_price' => $usesPrices ? $maxPrice : null,
            'near' => isset($valid['near']) ? array_map(floatval(...), explode(',', $valid['near'])) : null,
        ];
    }

    public function hasPricesTheWrongWayRound(): bool
    {
        $valid = $this->getValidatorInstance()->valid();

        return isset($valid['min_price'], $valid['max_price']) && (int) $valid['min_price'] > (int) $valid['max_price'];
    }
}
