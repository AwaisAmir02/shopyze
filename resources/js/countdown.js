// Countdown blocks (components/storefront/countdown.blade.php). The server prints the time that is left; this keeps it running.

const SIZES = { days: 86400, hours: 3600, minutes: 60, seconds: 1 };

export function initCountdowns() {
    const blocks = [...document.querySelectorAll('[data-countdown]')];
    if (!blocks.length) return;

    const tick = () => blocks.forEach((block) => {
        if (!block.isConnected) return;
        let left = Math.max(0, Math.floor(Number(block.dataset.countdown) - Date.now() / 1000));
        if (left === 0) return end(block);
        Object.entries(SIZES).forEach(([part, size]) => {
            block.querySelector(`[data-countdown-part="${part}"]`).textContent = String(Math.floor(left / size)).padStart(2, '0');
            left %= size;
        });
    });
    tick();
    setInterval(tick, 1000);
}

function end(block) {
    const text = block.querySelector('[data-countdown-ended]');
    if (!text) return (block.closest('.block-styled') ?? block).remove();
    block.querySelector('[data-countdown-running]')?.remove();
    text.classList.remove('hidden');
}
