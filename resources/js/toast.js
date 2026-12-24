export function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = type === 'error' ? 'toast toast--error' : 'toast';

    const text = document.createElement('p');
    text.textContent = message;

    const close = document.createElement('button');
    close.type = 'button';
    close.textContent = 'Close';
    close.dataset.dismissToast = '';

    toast.append(text, close);
    document.querySelector('[data-toasts]').replaceChildren(toast);
}

export function startToasts() {
    document.addEventListener('click', (event) => {
        event.target.closest('[data-dismiss-toast]')?.closest('.toast').remove();
    });
}
