const MAX_SIDE = 1600;
const JPEG_QUALITY = 0.82;

/**
 * Resize the chosen photos in the browser so they upload quickly on a phone
 * connection. Without JavaScript, or if a photo cannot be read, the original
 * file is sent and the server checks it as usual.
 */
export function shrinkPhotosBeforeUpload(input) {
    const status = document.getElementById('photos-status');
    const submitButton = input.form.querySelector('button[type="submit"]');
    const maxPhotos = Number(input.dataset.maxPhotos);

    input.addEventListener('change', async () => {
        const originals = [...input.files];

        if (originals.length === 0) {
            status.textContent = '';
            return;
        }

        submitButton.disabled = true;
        status.textContent = 'Preparing photos…';

        try {
            const files = new DataTransfer();

            // One at a time, because large photos can exhaust a phone's memory.
            for (const original of originals.slice(0, maxPhotos)) {
                files.items.add(await shrink(original));
            }

            input.files = files.files;
            status.textContent = originals.length > maxPhotos
                ? `Only the first ${maxPhotos} photos were kept.`
                : `${originals.length} ${originals.length === 1 ? 'photo' : 'photos'} ready.`;
        } catch {
            status.textContent = '';
        } finally {
            submitButton.disabled = false;
        }
    });
}

async function shrink(file) {
    let bitmap;

    try {
        bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    } catch {
        return file;
    }

    const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);

    const context = canvas.getContext('2d');
    context.fillStyle = '#ffffff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close();

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', JPEG_QUALITY));

    if (blob === null || blob.size >= file.size) {
        return file;
    }

    return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
}
