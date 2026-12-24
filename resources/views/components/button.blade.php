<button {{ $attributes->merge(['type' => 'submit', 'class' => 'cursor-pointer rounded-md bg-brand px-4 py-3 font-medium text-white hover:bg-brand-dark']) }}>
    {{ $slot }}
</button>
