/**
 * Show the seller whether their address can be found. The page asks our own
 * server, never OpenCage, so the API key stays secret.
 */
export function startAddressLookup(button) {
    const { address, city_id: city, _token: token } = button.form.elements;
    const status = button.form.querySelector('[data-address-status]');
    let request = null;

    const reset = () => {
        request?.abort();
        status.textContent = '';
    };

    address.addEventListener('input', reset);
    city.addEventListener('change', reset);

    button.addEventListener('click', async () => {
        if (!city.value || !address.value.trim()) {
            status.textContent = 'Choose a city and write an address first.';
            return;
        }

        request?.abort();
        request = new AbortController();
        const { signal } = request;
        const body = new FormData();
        body.set('_token', token.value);
        body.set('city_id', city.value);
        body.set('address', address.value);
        status.textContent = 'Looking up address…';

        try {
            const response = await fetch(button.dataset.addressLookup, {
                method: 'POST',
                body,
                headers: { Accept: 'application/json' },
                signal,
            });

            if (response.status === 429) {
                status.textContent = 'Too many tries. Wait a minute. You can still post your listing.';
                return;
            }

            if (!response.ok) {
                throw new Error(`Unexpected status ${response.status}`);
            }

            const { found, label } = await response.json();
            status.textContent = found
                ? `✓ Found: ${label}`
                : 'We could not find this address. You can still post it.';
        } catch {
            if (!signal.aborted) {
                status.textContent = 'Address lookup did not work. You can still post your listing.';
            }
        }
    });
}
