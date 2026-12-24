/**
 * Play the "accepted" animation the first time a buyer sees it, not on every
 * visit. The content is visible with or without this.
 */
export function startRevealOnce() {
    document.querySelectorAll('[data-reveal-once]').forEach((element) => {
        const key = `marketplace.seen.${element.dataset.revealOnce}`;

        try {
            if (localStorage.getItem(key)) {
                return;
            }

            localStorage.setItem(key, '1');
        } catch {
            return;
        }

        element.classList.add('just-accepted');
    });
}
