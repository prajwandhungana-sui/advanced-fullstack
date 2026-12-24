@props(['rows'])

@if ($rows)
    <dl {{ $attributes->merge(['class' => 'facts']) }}>
        @foreach ($rows as $label => $value)
            <div>
                <dt>{{ $label }}</dt>
                <dd>{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
@endif
