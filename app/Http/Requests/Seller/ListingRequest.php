<?php

namespace App\Http\Requests\Seller;

use App\Enums\ListingType;
use App\Models\Category;
use App\Models\City;
use App\Models\Listing;
use App\Models\ListingImage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ListingRequest extends FormRequest
{
    /**
     * Posting is limited to sellers by the route. Editing also needs ownership.
     */
    public function authorize(): bool
    {
        $listing = $this->listing();

        return $listing === null || $this->user()->can('update', $listing);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => [Rule::requiredIf($this->listing() === null), Rule::excludeIf($this->listing() !== null), 'integer', Rule::exists(Category::class, 'id')],
            'title' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:5000'],
            'type' => ['required', Rule::enum(ListingType::class)],
            'price' => ['required', 'integer', 'min:1', 'max:100000000000'],
            'city_id' => ['required', 'integer', Rule::exists(City::class, 'id')],
            'address' => ['required', 'string', 'max:255'],
            ...$this->detailRules(),
            'photos' => ['array', 'max:'.config('marketplace.max_photos')],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'thumbnails' => ['array', 'max:'.config('marketplace.max_photos')],
            'thumbnails.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:200'],
            'remove_photos' => ['array'],
            'remove_photos.*' => ['integer', Rule::exists(ListingImage::class, 'id')->where('listing_id', $this->listing()?->id)],
        ];
    }

    /**
     * Check the photo limit against the photos the listing already has.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $listing = $this->listing();

                if ($listing === null || $validator->errors()->isNotEmpty()) {
                    return;
                }

                $keptCount = $listing->images()->whereNotIn('id', $this->input('remove_photos', []))->count();

                if ($keptCount + count($this->file('photos', [])) > config('marketplace.max_photos')) {
                    $validator->errors()->add('photos', $this->messages()['photos.max']);
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxPhotos = config('marketplace.max_photos');

        return [
            'photos.max' => "A listing can have up to {$maxPhotos} photos.",
            'photos.*.image' => 'Photos must be JPG, PNG or WebP images.',
            'photos.*.mimes' => 'Photos must be JPG, PNG or WebP images.',
            'photos.*.max' => 'Each photo must be 2 MB or smaller.',
            'thumbnails.*' => 'The photos could not be prepared. Choose them again.',
            'photos.*.uploaded' => 'A photo could not be uploaded. Each photo must be 2 MB or smaller.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = ['category_id' => 'category', 'city_id' => 'city'];

        foreach ($this->category()?->detailFields() ?? [] as $key => $field) {
            $attributes["details.{$key}"] = mb_strtolower($field['label']);
        }

        return $attributes;
    }

    /**
     * The validated values that belong on the listing itself.
     *
     * @return array<string, mixed>
     */
    public function listingAttributes(): array
    {
        return [
            ...$this->safe()->except(['photos', 'thumbnails', 'remove_photos', 'details']),
            'details' => $this->validated('details', []),
        ];
    }

    /**
     * Build the rules for the extra fields of the listing's category.
     *
     * @return array<string, array<mixed>>
     */
    private function detailRules(): array
    {
        $rules = [];

        foreach ($this->category()?->detailFields() ?? [] as $key => $field) {
            $rules["details.{$key}"] = ['required', ...match ($field['type']) {
                'select' => [Rule::in(array_keys($field['options']))],
                'number' => [isset($field['step']) ? 'decimal:0,2' : 'integer', "min:{$field['min']}", "max:{$field['max']}", 'numeric'],
                default => ['string', 'max:100'],
            }];
        }

        return $rules;
    }

    private function listing(): ?Listing
    {
        return $this->route('listing');
    }

    /**
     * A listing keeps its category for life, so only new ones read it from
     * the form.
     */
    private function category(): ?Category
    {
        return once(fn (): ?Category => $this->listing() !== null
            ? $this->listing()->category
            : Category::find($this->integer('category_id')));
    }
}
