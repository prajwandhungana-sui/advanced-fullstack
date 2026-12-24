@props(['name', 'id' => $name])

@error($name)
    <p id="{{ $id }}-error" class="text-sm text-red-700">{{ $message }}</p>
@enderror
