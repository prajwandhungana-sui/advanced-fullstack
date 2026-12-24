/**
 * Sort by distance. The position is rounded to about 1 km before it leaves the
 * phone, because the search address can be shared and ends up in server logs.
 */
export function startNearMe(button) {
    const field = button.form.elements.near;
    const status = button.form.querySelector('[data-near-status]');

    if (!navigator.geolocation) {
        button.hidden = true;
        return;
    }

    button.addEventListener('click', () => {
        status.textContent = 'Finding your location…';

        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                field.value = `${coords.latitude.toFixed(2)},${coords.longitude.toFixed(2)}`;
                status.textContent = 'Nearest listings come first.';
                field.dispatchEvent(new Event('input', { bubbles: true }));
            },
            () => {
                status.textContent = 'Location is off. Choose a city instead.';
            },
            { timeout: 10000, maximumAge: 300000 },
        );
    });
}
