// Custom HTML blocks (components/storefront/custom-html.blade.php): makes each frame as tall as what is in it.
// The frame is another site to the browser, so its height comes as a message. Nothing else is taken from it.

const TALLEST = 8000;

export function initCustomHtml() {
    window.addEventListener('message', (event) => {
        const height = event.data?.customHtmlHeight;
        if (!Number.isFinite(height)) return;
        const frame = [...document.querySelectorAll('iframe[data-custom-html]')].find((one) => one.contentWindow === event.source);
        if (frame) frame.style.height = `${Math.min(Math.max(height, 0), TALLEST)}px`;
    });
    // Those that were loaded before this script.
    document.querySelectorAll('iframe[data-custom-html]').forEach((frame) => frame.contentWindow?.postMessage('height', '*'));
}
