import { startCamera } from './camera';
import { shrinkPhoto } from './shrink-photos';

const MAX_BYTES = 2 * 1024 * 1024;

/**
 * Collect photos from the gallery and the camera, show them, and put them in
 * the form's file input. Without JavaScript the file input works by itself.
 */
export function startPhotoPicker(input) {
    const form = input.form;
    const status = document.getElementById('photos-status');
    const previews = form.querySelector('[data-previews]');
    const thumbnailInput = form.querySelector('[data-thumbnails]');
    const submitButton = form.querySelector('button[type="submit"]');
    const maxPhotos = Number(input.dataset.maxPhotos);
    let photos = [];
    let queue = Promise.resolve();
    let waiting = 0;

    // Photos already saved with the listing count towards the limit.
    const savedCount = () => form.querySelectorAll('[name="remove_photos[]"]:not(:checked)').length;

    function add(files) {
        waiting += 1;
        submitButton.disabled = true;

        // One batch at a time, so quick camera taps stay in order.
        queue = queue.then(() => prepare(files)).catch(() => {
            status.textContent = 'Photos could not be prepared. Try again.';
        }).finally(() => {
            waiting -= 1;
            submitButton.disabled = waiting > 0;
        });
    }

    async function prepare(files) {
        const messages = [];

        // One at a time, because large photos can exhaust a phone's memory.
        for (const [index, file] of files.entries()) {
            if (savedCount() + photos.length >= maxPhotos) {
                messages.push(`A listing can have up to ${maxPhotos} photos.`);
                break;
            }

            status.textContent = `Preparing photo ${index + 1} of ${files.length}…`;
            const result = await shrinkPhoto(file);

            if (result.photo.size > MAX_BYTES) {
                messages.push(`${file.name} is over 2 MB. Choose a smaller photo.`);
            } else {
                photos.push({ ...result, address: URL.createObjectURL(result.thumbnail ?? result.photo) });
            }
        }

        update(messages);
    }

    function update(messages = []) {
        input.files = fileList(photos.map(({ photo }) => photo));

        // The server matches copies by order, so send all of them or none.
        const thumbnails = photos.map(({ thumbnail }) => thumbnail);
        thumbnailInput.files = fileList(thumbnails.every(Boolean) ? thumbnails : []);

        previews.replaceChildren(...photos.map(preview));
        const ready = photos.length === 1 ? '1 photo ready.' : `${photos.length} photos ready.`;
        status.textContent = [...messages, photos.length ? ready : ''].join(' ').trim();
    }

    function preview(photo, index) {
        const item = document.createElement('li');
        item.className = 'preview';

        const image = document.createElement('img');
        image.src = photo.address;
        image.alt = `New photo ${index + 1}`;
        image.className = 'photo-fill';

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.textContent = 'Remove';
        remove.setAttribute('aria-label', `Remove new photo ${index + 1}`);
        remove.addEventListener('click', () => {
            URL.revokeObjectURL(photo.address);
            photos = photos.filter((other) => other !== photo);
            update();
            input.focus();
        });

        item.append(image, remove);

        if (index === 0 && savedCount() === 0) {
            const cover = document.createElement('span');
            cover.className = 'tag';
            cover.textContent = 'Cover';
            item.append(cover);
        }

        return item;
    }

    input.addEventListener('change', () => {
        const files = [...input.files];

        // Closing the file chooser can empty the input, so fill it again.
        input.files = fileList(photos.map(({ photo }) => photo));

        if (files.length > 0) {
            add(files);
        }
    });

    form.addEventListener('change', (event) => {
        if (event.target.name === 'remove_photos[]') {
            previews.replaceChildren(...photos.map(preview));
        }
    });

    startCamera(form, {
        onPhoto: (file) => add([file]),
        onError: () => {
            status.textContent = 'Camera could not open. Choose photos instead.';
        },
    });
}

function fileList(files) {
    const transfer = new DataTransfer();
    files.forEach((file) => transfer.items.add(file));

    return transfer.files;
}
