{{-- Opened by photo-picker.js. The camera stops as soon as this closes. --}}
<dialog class="dialog" data-camera aria-labelledby="camera-title">
    <div class="stack">
        <h2 id="camera-title" class="text-2xl">Take a photo</h2>
        <video class="camera__view" autoplay playsinline muted data-camera-view></video>
        <div class="cluster">
            <x-button type="button" data-camera-take>Take photo</x-button>
            <x-button type="button" variant="outline" data-camera-close>Close</x-button>
        </div>
    </div>
</dialog>
