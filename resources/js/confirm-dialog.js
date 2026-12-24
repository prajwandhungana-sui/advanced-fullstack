/**
 * Ask before submitting any form that has a data-confirm question.
 */
export function startConfirmDialogs() {
    const dialog = document.querySelector('[data-confirm-dialog]');

    document.addEventListener('submit', (event) => {
        const form = event.target;
        const question = form.dataset.confirm;

        if (!question || form.dataset.confirmed) {
            return;
        }

        event.preventDefault();
        dialog.querySelector('[data-confirm-question]').textContent = question;
        dialog.querySelector('[data-confirm-yes]').textContent = form.dataset.confirmYes ?? 'Yes, continue';
        dialog.returnValue = 'no';
        dialog.addEventListener('close', () => {
            if (dialog.returnValue === 'yes') {
                form.dataset.confirmed = 'true';
                form.requestSubmit();
            }
        }, { once: true });
        dialog.showModal();
    });
}
