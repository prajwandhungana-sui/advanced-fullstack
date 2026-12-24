@props(['status'])

<span {{ $attributes->merge(['class' => 'status status--'.$status->value]) }}>{{ $status->label() }}</span>
