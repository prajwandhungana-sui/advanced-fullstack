import { showToast } from './toast';

/**
 * Save and unsave without reloading. The same form works without JavaScript.
 */
export function startFavourites() {
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-favourite]');

        if (!form) {
            return;
        }

        event.preventDefault();

        if (form.dataset.busy) {
            return;
        }

        const body = new FormData(form);
        const willBeSaved = form.elements._method.value === 'POST';

        form.dataset.busy = 'true';
        show(form, willBeSaved);
        form.querySelector('button').classList.toggle('is-popping', willBeSaved);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body,
                headers: { Accept: 'application/json' },
            });

            if (response.status === 401 || response.status === 419) {
                window.location.reload();
                return;
            }

            if (!response.ok) {
                throw new Error(`Unexpected status ${response.status}`);
            }

            show(form, (await response.json()).saved);
        } catch {
            show(form, !willBeSaved);
            showToast(willBeSaved ? 'Not saved. Try again.' : 'Not removed. Try again.', 'error');
        } finally {
            delete form.dataset.busy;
        }
    });
}

function show(form, saved) {
    form.elements._method.value = saved ? 'DELETE' : 'POST';
    form.querySelector('button').setAttribute('aria-pressed', String(saved));
    form.querySelector('[data-favourite-label]').textContent = saved ? 'Saved' : 'Save';
}
