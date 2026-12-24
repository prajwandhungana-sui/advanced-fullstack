/**
 * After a form with data-busy-label is sent, change its button's text and ignore a
 * second tap. The button is not disabled, so keyboard focus stays on it.
 */
export function startBusyForms() {
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!form.dataset.busyLabel || event.defaultPrevented) {
            return;
        }

        const button = form.querySelector('[type="submit"]');

        if (button.getAttribute('aria-busy') === 'true') {
            event.preventDefault();
            return;
        }

        button.dataset.idleHtml = button.innerHTML;
        button.textContent = form.dataset.busyLabel;
        button.setAttribute('aria-busy', 'true');
    });

    // The Back button can restore the page with the button still busy.
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }

        document.querySelectorAll('[data-idle-html]').forEach((button) => {
            button.innerHTML = button.dataset.idleHtml;
            button.removeAttribute('aria-busy');
            delete button.dataset.idleHtml;
        });
    });
}
