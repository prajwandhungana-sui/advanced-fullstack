/**
 * Take photos inside the page. Browsers only allow this on https or localhost,
 * so anywhere else the button is hidden and the normal upload remains.
 */
export function startCamera(form, { onPhoto, onError }) {
    const openButton = form.querySelector('[data-camera-open]');
    const dialog = form.querySelector('[data-camera]');
    const view = dialog.querySelector('[data-camera-view]');
    let stream = null;

    if (!navigator.mediaDevices?.getUserMedia) {
        openButton.hidden = true;
        return;
    }

    openButton.addEventListener('click', async () => {
        openButton.disabled = true;

        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'environment', width: { ideal: 1600 } },
                audio: false,
            });
            view.srcObject = stream;
            dialog.showModal();
        } catch {
            onError();
        } finally {
            openButton.disabled = false;
        }
    });

    dialog.querySelector('[data-camera-take]').addEventListener('click', () => {
        // The camera needs a moment before its first picture arrives.
        if (!view.videoWidth) {
            return;
        }

        const canvas = document.createElement('canvas');
        canvas.width = view.videoWidth;
        canvas.height = view.videoHeight;
        canvas.getContext('2d').drawImage(view, 0, 0);
        canvas.toBlob((blob) => {
            if (blob) {
                onPhoto(new File([blob], `camera-${Date.now()}.jpg`, { type: 'image/jpeg' }));
            } else {
                onError();
            }
        }, 'image/jpeg', 0.92);
        dialog.close();
    });

    dialog.querySelector('[data-camera-close]').addEventListener('click', () => dialog.close());

    // Also runs for the Escape key, so the camera light always goes off.
    dialog.addEventListener('close', () => {
        stream?.getTracks().forEach((track) => track.stop());
        view.srcObject = null;
    });
}
