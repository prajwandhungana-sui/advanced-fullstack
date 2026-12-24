/**
 * On a phone the filter panel is a sheet that slides up from the bottom.
 */
export function startFilterSheet(sheet) {
    const openButton = document.querySelector('[data-open-filters]');
    const shade = document.querySelector('.filters-shade');

    const setOpen = (open) => {
        sheet.classList.toggle('is-open', open);
        shade.classList.toggle('is-open', open);
        openButton.setAttribute('aria-expanded', String(open));
        (open ? sheet.querySelector('#filters-title') : openButton).focus();

        if (!open) {
            sheet.dispatchEvent(new Event('filters:closed'));
        }
    };

    // Live search asks for this after "Apply filters".
    sheet.addEventListener('filters:close', () => {
        if (sheet.classList.contains('is-open')) {
            setOpen(false);
        }
    });

    openButton.addEventListener('click', () => setOpen(true));
    document.querySelectorAll('[data-close-filters]').forEach((element) => {
        element.addEventListener('click', () => setOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (!sheet.classList.contains('is-open')) {
            return;
        }

        if (event.key === 'Escape') {
            setOpen(false);
        }

        if (event.key === 'Tab') {
            const items = [...sheet.querySelectorAll('button, input, select, a[href]')].filter((item) => !item.disabled && item.offsetParent !== null);
            const edge = event.shiftKey ? items[0] : items.at(-1);
            const atStart = event.shiftKey && !items.includes(document.activeElement);

            if (document.activeElement === edge || atStart) {
                event.preventDefault();
                (event.shiftKey ? items.at(-1) : items[0]).focus();
            }
        }
    });
}
