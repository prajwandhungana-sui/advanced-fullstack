import { readCity, rememberCity } from './city-theme';

const STORAGE_KEY = 'marketplace.filters';
const REMEMBERED = ['category', 'type', 'min_price', 'max_price'];
const TYPING_PAUSE = 350;

/**
 * Update the results without reloading the page. The server sends the same
 * HTML it uses for the full page, and the web address always matches the
 * results, so Back, Reload and sharing work.
 */
export function startLiveSearch(form) {
    const results = document.querySelector('[data-results]');
    const title = document.querySelector('[data-results-title]');
    const status = document.querySelector('[data-results-status]');
    const errorBox = document.querySelector('[data-results-error]');
    const priceError = form.querySelector('[data-price-error]');
    const showButton = form.querySelector('[data-show-results]');
    const lastFiltersButton = form.querySelector('[data-last-filters]');
    const sheet = form.querySelector('[data-filters]');
    const applyLabel = showButton.textContent;
    const phone = window.matchMedia('(max-width: 59.99rem)');
    let request = null;
    let counting = null;
    let timer = null;
    let retry = null;

    function addressFromForm() {
        const params = new URLSearchParams();

        new FormData(form).forEach((value, key) => {
            if (value.trim() !== '') {
                params.set(key, value.trim());
            }
        });

        if (!params.has('city')) {
            params.set('city', 'all');
        }

        return `${form.action}?${params}`;
    }

    function fillForm(params) {
        ['q', 'city', 'category', 'type', 'min_price', 'max_price', 'near'].forEach((name) => {
            const value = params.get(name) ?? '';
            form.elements[name].value = name === 'city' && value === 'all' ? '' : value;
        });
        form.querySelector('[data-near-status]').textContent = '';
        pricesAreRight();
    }

    function pricesAreRight() {
        const { min_price: lowest, max_price: highest } = form.elements;
        const wrong = lowest.value !== '' && highest.value !== '' && Number(lowest.value) > Number(highest.value);
        priceError.textContent = wrong ? 'Lowest price must be less than highest price.' : '';

        return !wrong;
    }

    async function getPart(address, part, signal) {
        const response = await fetch(address, { headers: { 'X-Fragment': part }, signal });

        if (!response.ok) {
            throw new Error(`Unexpected status ${response.status}`);
        }

        return response.text();
    }

    async function load(address) {
        // A slow answer for the last search must not replace the new one.
        clearTimeout(timer);
        counting?.abort();
        request?.abort();
        request = new AbortController();
        const { signal } = request;
        const count = results.querySelector('[data-results-count]');
        count.dataset.text ??= count.textContent;
        count.textContent = 'Updating…';
        results.setAttribute('aria-busy', 'true');
        errorBox.hidden = true;

        try {
            results.innerHTML = await getPart(address, 'results', signal);
            title.textContent = results.querySelector('[data-results-heading]').dataset.resultsHeading;
            status.textContent = results.querySelector('[data-results-count]').textContent;
            showButton.textContent = applyLabel;
            rememberFilters();
        } catch {
            if (signal.aborted) {
                return;
            }

            // The old results stay on the page.
            count.textContent = count.dataset.text;
            showError(() => load(address));
        }

        results.removeAttribute('aria-busy');
    }

    function showError(action) {
        retry = action;
        errorBox.hidden = false;
    }

    /** Search with the form's values and put them in the web address. */
    function search({ newEntry }) {
        clearTimeout(timer);

        if (!pricesAreRight()) {
            return false;
        }

        const address = addressFromForm();

        if (newEntry && address !== window.location.href) {
            history.pushState(null, '', address);
        } else {
            history.replaceState(null, '', address);
        }

        rememberCity(form.elements.city.value || 'all');
        load(address);

        return true;
    }

    /** In the phone sheet, only fetch the number until the button is tapped. */
    async function showCount() {
        if (!pricesAreRight()) {
            return;
        }

        counting?.abort();
        counting = new AbortController();
        const { signal } = counting;
        showButton.textContent = 'Counting…';

        try {
            const count = (await getPart(addressFromForm(), 'count', signal)).trim();
            showButton.textContent = count.startsWith('0 ') ? 'No listings match' : `Show ${count}`;
        } catch {
            if (!signal.aborted) {
                showButton.textContent = applyLabel;
            }
        }
    }

    form.addEventListener('input', (event) => {
        const isTyped = ['q', 'min_price', 'max_price'].includes(event.target.name);
        const inSheet = phone.matches && sheet.contains(event.target);

        clearTimeout(timer);
        timer = setTimeout(() => {
            if (inSheet) {
                showCount();
            } else {
                search({ newEntry: !isTyped });
            }
        }, isTyped ? TYPING_PAUSE : 0);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();

        if (search({ newEntry: true })) {
            sheet.dispatchEvent(new Event('filters:close'));
        }
    });

    // Closing the sheet without "Apply filters" drops the unused choices.
    sheet.addEventListener('filters:closed', () => {
        clearTimeout(timer);
        counting?.abort();
        showButton.textContent = applyLabel;
        fillForm(new URLSearchParams(window.location.search));
    });

    document.addEventListener('click', (event) => {
        const opensNewTab = event.ctrlKey || event.metaKey || event.shiftKey;
        const link = event.target.closest('[data-search-link], [data-load-more]');

        if (!link || opensNewTab) {
            return;
        }

        event.preventDefault();

        if (link.matches('[data-load-more]')) {
            loadMore(link);
            return;
        }

        const focusWasInResults = results.contains(link);
        fillForm(new URL(link.href).searchParams);
        search({ newEntry: true });
        sheet.dispatchEvent(new Event('filters:close'));

        // The link is about to disappear, so give the focus a stable place.
        if (focusWasInResults) {
            form.elements.q.focus({ preventScroll: true });
        }
    });

    async function loadMore(link) {
        if (link.getAttribute('aria-busy') === 'true' || results.getAttribute('aria-busy') === 'true') {
            return;
        }

        // Shared with load(), so a new search cancels this.
        request?.abort();
        request = new AbortController();
        const { signal } = request;
        link.setAttribute('aria-busy', 'true');
        link.textContent = 'Loading…';
        errorBox.hidden = true;

        try {
            const page = document.createElement('template');
            page.innerHTML = await getPart(link.href, 'results', signal);
            const cards = [...page.content.querySelectorAll('[data-results-grid] > *')];
            const pager = page.content.querySelector('[data-results-pager]');

            results.querySelector('[data-results-grid]').append(...cards);
            results.querySelector('[data-results-pager]').replaceChildren(...(pager?.childNodes ?? []));
            status.textContent = `${cards.length} more listings`;
            cards[0]?.querySelector('a').focus({ preventScroll: true });
        } catch {
            if (!signal.aborted) {
                link.removeAttribute('aria-busy');
                link.textContent = 'Load more';
                showError(() => {
                    errorBox.hidden = true;
                    loadMore(link);
                });
                errorBox.scrollIntoView({ block: 'nearest' });
            }
        }
    }

    document.querySelector('[data-results-retry]').addEventListener('click', () => retry?.());

    window.addEventListener('popstate', () => {
        fillForm(new URLSearchParams(window.location.search));
        load(window.location.href);
    });

    /** Keep the last filters on this phone, but never the location. */
    function rememberFilters() {
        const params = new URLSearchParams(window.location.search);
        const saved = new URLSearchParams(REMEMBERED.filter((name) => params.get(name)).map((name) => [name, params.get(name)]));

        if (saved.size > 0) {
            const labels = REMEMBERED.map((name) => results.querySelector(`[data-filter="${name}"]`)?.dataset.label);

            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify({ query: String(saved), label: labels.filter(Boolean).join(', ') }));
            } catch {
                // Storage can be blocked. Searching still works.
            }
        }

        offerLastFilters(saved.size > 0);
    }

    function offerLastFilters(hasFilters) {
        let last = null;

        try {
            last = JSON.parse(localStorage.getItem(STORAGE_KEY));
        } catch {
            // Blocked or damaged storage means there is nothing to offer.
        }

        lastFiltersButton.hidden = hasFilters || !last?.query || !last.label;
        lastFiltersButton.textContent = last?.label ? `Use last filters: ${last.label}` : '';
        lastFiltersButton.dataset.query = last?.query ?? '';
    }

    lastFiltersButton.addEventListener('click', () => {
        const last = new URLSearchParams(lastFiltersButton.dataset.query);
        REMEMBERED.forEach((name) => {
            form.elements[name].value = last.get(name) ?? '';
        });

        if (search({ newEntry: true })) {
            sheet.dispatchEvent(new Event('filters:close'));
        }
    });

    rememberFilters();

    // "Browse" has no filters in its address, so start in the remembered city.
    const city = readCity();
    const hasOption = [...form.elements.city.options].some((option) => option.value === city);

    if (window.location.search === '' && city && hasOption) {
        form.elements.city.value = city;
        search({ newEntry: false });
    }
}
