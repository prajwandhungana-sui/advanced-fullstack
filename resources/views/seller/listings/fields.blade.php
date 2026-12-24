<x-field name="title" label="Title" maxlength="100" :value="$listing?->title" required />
<x-field name="description" label="Description" type="textarea" maxlength="5000" :value="$listing?->description" required />

<div class="grid gap-5 sm:grid-cols-2">
    <x-select
        name="type"
        label="For sale or rent"
        :options="collect(App\Enums\ListingType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()])"
        :value="$listing?->type->value"
        required
    />
    <x-field name="price" label="Price in rupees (per month for rent)" type="number" inputmode="numeric" min="1" step="1" :value="$listing?->price" required />

    @foreach ($category->detailFields() as $key => $field)
        @if ($field['type'] === 'select')
            <x-select :name="'details['.$key.']'" :label="$field['label']" :options="$field['options']" :value="$listing?->details[$key] ?? null" required />
        @elseif ($field['type'] === 'number')
            <x-field :name="'details['.$key.']'" :label="$field['label']" type="number" :min="$field['min']" :max="$field['max']" :step="$field['step'] ?? 1" :value="$listing?->details[$key] ?? null" required />
        @else
            <x-field :name="'details['.$key.']'" :label="$field['label']" maxlength="100" :value="$listing?->details[$key] ?? null" required />
        @endif
    @endforeach

    <x-select name="city_id" label="City" placeholder="Choose a city" :options="$cities->pluck('name', 'id')" :value="$listing?->city_id ?? auth()->user()->city_id" required />
    <x-field name="address" label="Address or area" maxlength="255" :value="$listing?->address" required />
</div>

@if ($listing?->images->isNotEmpty())
    <fieldset class="flex flex-col gap-2">
        <legend class="mb-2 font-medium">Current photos</legend>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            @foreach ($listing->images as $image)
                <label class="flex cursor-pointer flex-col gap-2">
                    <img src="{{ $image->url }}" alt="Photo {{ $loop->iteration }}" class="aspect-4/3 w-full rounded-md bg-stone-200 object-cover">
                    <span class="flex items-center gap-2">
                        <input type="checkbox" name="remove_photos[]" value="{{ $image->id }}" class="size-5 accent-brand" @checked(in_array($image->id, (array) old('remove_photos', [])))>
                        Remove
                    </span>
                </label>
            @endforeach
        </div>
    </fieldset>
@endif

@php($photoErrors = collect($errors->get('photos'))->merge(collect($errors->get('photos.*'))->flatten())->unique())

<div class="flex flex-col gap-1">
    <label for="photos" class="font-medium">{{ $listing ? 'Add photos' : 'Photos' }}</label>
    <p id="photos-hint" class="text-sm text-stone-600">
        Up to {{ config('marketplace.max_photos') }} photos in total, as JPG, PNG or WebP. The first one is the cover.
    </p>
    <input
        id="photos"
        name="photos[]"
        type="file"
        accept="image/jpeg,image/png,image/webp"
        multiple
        aria-describedby="photos-hint photos-status"
        data-shrink-photos
        data-max-photos="{{ config('marketplace.max_photos') }}"
        class="w-full rounded-md border border-stone-400 bg-white p-2 file:mr-3 file:rounded-md file:border-0 file:bg-brand-light file:px-3 file:py-2 file:font-medium file:text-brand-dark"
    >
    <p id="photos-status" role="status" class="text-sm text-stone-700"></p>
    @foreach ($photoErrors as $message)
        <p class="text-sm text-red-700">{{ $message }}</p>
    @endforeach
    @if ($errors->any())
        <p class="text-sm text-stone-700">If you chose photos, choose them again before sending the form.</p>
    @endif
</div>
