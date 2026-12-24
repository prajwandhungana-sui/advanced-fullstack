const STORAGE_KEY = 'marketplace.city';
const root = document.documentElement;

export function readCity() {
    try {
        return localStorage.getItem(STORAGE_KEY);
    } catch {
        return null;
    }
}

function applyCity(city) {
    if (city === 'all') {
        root.removeAttribute('data-city');
    } else {
        root.dataset.city = city;
    }

    document.querySelectorAll('[data-city-picker] input').forEach((input) => {
        input.checked = input.value === city;
    });
}

/** Remember a city slug, or "all", and use its colour. */
export function rememberCity(city) {
    try {
        localStorage.setItem(STORAGE_KEY, city);
    } catch {
        // Storage can be blocked. The colour still changes on this page.
    }

    applyCity(city);
}

export function startCityPicker() {
    applyCity(readCity() ?? root.dataset.city ?? 'all');

    document.addEventListener('change', (event) => {
        if (!event.target.closest('[data-city-picker]')) {
            return;
        }

        rememberCity(event.target.value);
    });

    // The Back button can restore an old copy of the page.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            applyCity(readCity() ?? root.dataset.city ?? 'all');
        }
    });
}
