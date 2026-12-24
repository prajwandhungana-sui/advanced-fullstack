<section class="form-part" aria-labelledby="part-details">
    <h2 id="part-details">Details</h2>
    <x-field name="title" label="Title" maxlength="100" :value="$listing?->title" required />
    <x-field name="description" label="Description" type="textarea" maxlength="5000" :value="$listing?->description" required />

    <div class="form-part__pair">
        <x-select
            name="type"
            label="For sale or rent"
            :options="collect(App\Enums\ListingType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()])"
            :value="$listing?->type->value"
            required
        />
        <x-field name="price" label="Price in rupees (per month for rent)" type="number" inputmode="numeric" min="1" step="1" :value="$listing?->price" required />
    </div>
</section>

@if ($category->detailFields())
<section class="form-part" aria-labelledby="part-category">
    <h2 id="part-category">About the {{ mb_strtolower($category->name) }}</h2>
    <div class="form-part__pair">
        @foreach ($category->detailFields() as $key => $field)
            @if ($field['type'] === 'select')
                <x-select :name="'details['.$key.']'" :label="$field['label']" :options="$field['options']" :value="$listing?->details[$key] ?? null" required />
            @elseif ($field['type'] === 'number')
                <x-field :name="'details['.$key.']'" :label="$field['label']" type="number" :min="$field['min']" :max="$field['max']" :step="$field['step'] ?? 1" :value="$listing?->details[$key] ?? null" required />
            @else
                <x-field :name="'details['.$key.']'" :label="$field['label']" maxlength="100" :value="$listing?->details[$key] ?? null" required />
            @endif
        @endforeach
    </div>
</section>
@endif

<section class="form-part" aria-labelledby="part-location">
    <h2 id="part-location">Location</h2>
    <div class="form-part__pair">
        <x-select name="city_id" label="City" placeholder="Choose a city" :options="$cities->pluck('name', 'id')" :value="$listing?->city_id ?? auth()->user()->city_id" required />
        <div class="grid gap-2">
            <x-field name="address" label="Address or area" maxlength="255" hint="Shown to everyone. An area or landmark is enough." :value="$listing?->address" required />
            <x-button type="button" variant="outline" class="needs-js self-start" data-address-lookup="{{ route('seller.address-lookups.store') }}">Find this address</x-button>
            <p role="status" class="small" data-address-status></p>
        </div>
    </div>
</section>

<section class="form-part" aria-labelledby="part-photos">
    <h2 id="part-photos">Photos</h2>
    @if ($listing?->images->isNotEmpty())
        <fieldset>
            <legend class="mb-2 font-bold">Current photos</legend>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($listing->images as $image)
                    <label class="grid cursor-pointer">
                        <img src="{{ $image->url }}" alt="Photo {{ $loop->iteration }}" class="aspect-4/3 w-full rounded-md bg-(--photo) object-cover">
                        <span class="check">
                            <input type="checkbox" name="remove_photos[]" value="{{ $image->id }}" @checked(in_array($image->id, (array) old('remove_photos', [])))>
                            Remove
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    @endif

    @php($photoErrors = collect($errors->get('photos'))->merge(collect($errors->get('photos.*'))->flatten())->unique())

    <div class="grid justify-items-start gap-2">
        <label for="photos" class="field__label">{{ $listing ? 'Add photos' : 'Choose photos' }}</label>
        <p id="photos-hint" class="field__hint">
            Up to {{ config('marketplace.max_photos') }} photos in total, as JPG, PNG or WebP. The first one is the cover.
        </p>
        <input
            id="photos"
            name="photos[]"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            multiple
            aria-describedby="photos-hint photos-status"
            data-photo-picker
            data-max-photos="{{ config('marketplace.max_photos') }}"
            class="file-input"
        >
        <input type="file" name="thumbnails[]" multiple hidden data-thumbnails>
        <x-button type="button" variant="outline" class="needs-js self-start" data-camera-open>Take photo</x-button>
        <p id="photos-status" role="status" class="small"></p>
        <ul class="previews w-full" data-previews></ul>
        <x-camera-dialog />
        @foreach ($photoErrors as $message)
            <p class="field__error">{{ $message }}</p>
        @endforeach
        @if ($errors->any())
            <p class="small">If you chose photos, choose them again before sending the form.</p>
        @endif
    </div>
</section>
