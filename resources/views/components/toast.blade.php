@props(['type' => 'success'])

<div {{ $attributes->class(['toast', 'toast--error' => $type === 'error'])->merge(['role' => $type === 'error' ? 'alert' : 'status']) }}>
    <p>{{ $slot }}</p>
    <button type="button" class="needs-js" data-dismiss-toast>Close</button>
</div>
