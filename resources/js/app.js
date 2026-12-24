import { shrinkPhotosBeforeUpload } from './shrink-photos';

document.querySelectorAll('[data-shrink-photos]').forEach(shrinkPhotosBeforeUpload);

document.addEventListener('submit', (event) => {
    const question = event.target.dataset.confirm;

    if (question && !window.confirm(question)) {
        event.preventDefault();
    }
});
