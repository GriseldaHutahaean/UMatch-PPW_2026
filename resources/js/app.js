//
import './product-pricing';

const navigationLoader = document.createElement('div');
navigationLoader.id = 'umatch-navigation-loader';
navigationLoader.setAttribute('aria-live', 'polite');
navigationLoader.setAttribute('aria-label', 'Memuat halaman');
navigationLoader.innerHTML = '<span class="umatch-navigation-spinner" aria-hidden="true"></span><span>Memuat fitur...</span>';
document.body.append(navigationLoader);

let navigationTimer;

function showNavigationLoader() {
    navigationLoader.classList.add('is-visible');
    window.clearTimeout(navigationTimer);
    navigationTimer = window.setTimeout(() => {
        navigationLoader.classList.remove('is-visible');
    }, 5000);
}

function hideNavigationLoader() {
    window.clearTimeout(navigationTimer);
    navigationLoader.classList.remove('is-visible');
}

document.addEventListener('click', (event) => {
    const link = event.target instanceof Element ? event.target.closest('a[href]') : null;

    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    const url = new URL(link.href, window.location.href);
    const isSamePageAnchor = url.origin === window.location.origin
        && url.pathname === window.location.pathname
        && url.search === window.location.search
        && url.hash !== '';

    if (url.origin !== window.location.origin || link.target === '_blank' || link.hasAttribute('download') || isSamePageAnchor) {
        return;
    }

    showNavigationLoader();
});

window.addEventListener('pageshow', hideNavigationLoader);
