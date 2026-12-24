/**
 * Show the latest listings for the chosen city without reloading the page.
 * The server sends the same HTML it uses for the full page.
 */
export function startLatestListings(container) {
    const loading = document.querySelector('[data-latest-loading]');
    let request = null;

    async function load(city) {
        // A slow answer for the last city must not replace the new one.
        request?.abort();
        request = new AbortController();
        const { signal } = request;

        container.replaceChildren(loading.content.cloneNode(true));

        try {
            const response = await fetch(`${container.dataset.latest}?city=${encodeURIComponent(city)}`, {
                headers: { 'X-Fragment': 'latest' },
                signal,
            });

            if (!response.ok) {
                throw new Error(`Unexpected status ${response.status}`);
            }

            container.innerHTML = await response.text();
        } catch {
            if (!signal.aborted) {
                showError(city);
            }
        }
    }

    function showError(city) {
        const box = document.createElement('div');
        box.className = 'empty';

        const text = document.createElement('p');
        text.textContent = 'Listings could not load. Check your connection.';

        const retry = document.createElement('button');
        retry.type = 'button';
        retry.className = 'btn btn--outline';
        retry.textContent = 'Try again';
        retry.addEventListener('click', () => load(city));

        box.append(text, retry);
        container.replaceChildren(box);
    }

    const picker = document.querySelector('[data-city-picker]');
    picker.addEventListener('change', (event) => load(event.target.value));

    // The city remembered on this device may differ from the server's guess.
    const remembered = picker.querySelector('input:checked')?.value;

    if (remembered && remembered !== container.dataset.latestCity) {
        load(remembered);
    }
}
