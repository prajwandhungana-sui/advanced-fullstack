/**
 * Thumbnails already work as plain links. This keeps the page still while the
 * photo strip moves, and marks the thumbnail of the photo on show.
 */
export function startGallery(gallery) {
    const strip = gallery.querySelector('.gallery__strip');
    const links = [...gallery.querySelectorAll('.gallery__thumbs a')];

    links.forEach((link, index) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            strip.scrollTo({ left: index * strip.clientWidth, behavior: reduced ? 'instant' : 'smooth' });
        });
    });

    strip.addEventListener('scroll', () => {
        const current = Math.round(strip.scrollLeft / strip.clientWidth);

        links.forEach((link, index) => {
            if (index === current) {
                link.setAttribute('aria-current', 'true');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }, { passive: true });
}
