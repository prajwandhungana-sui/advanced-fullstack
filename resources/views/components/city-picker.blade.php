@props(['cities', 'selected' => null])

{{-- Real radio buttons, so the choice is also sent with the form around it. --}}
<fieldset {{ $attributes }} data-city-picker>
    <legend class="mb-2 font-bold">Choose your city</legend>
    <div class="city-signs">
        @foreach ($cities as $city)
            <label class="city-sign">
                <input type="radio" name="city" value="{{ $city->slug }}" @checked($selected === $city->slug)>
                {{ $city->name }}
                @if ($nativeName = config('marketplace.native_city_names.'.$city->slug))
                    <span lang="ne">{{ $nativeName }}</span>
                @endif
            </label>
        @endforeach
        <label class="city-sign">
            <input type="radio" name="city" value="all" @checked($selected === null)>
            All cities
            <span lang="ne">सबै सहर</span>
        </label>
    </div>
</fieldset>
