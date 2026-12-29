/**
 * A line for this period over a quieter one for the period before, drawn into
 *   <div data-line-chart data-points='[{label, value, before_label, before}]' data-money="Rs "></div>
 * The numbers are also in a table next to it, so nothing depends on this script.
 * Pointing at the chart (or focusing it and using the arrow keys) reads out a day.
 */
const NS = 'http://www.w3.org/2000/svg';
const HEIGHT = 220;
const PAD = { top: 12, right: 12, bottom: 26, left: 52 };

const make = (name, attrs, parent) => {
    const el = document.createElementNS(NS, name);
    Object.entries(attrs).forEach(([key, value]) => el.setAttribute(key, value));
    parent?.append(el);

    return el;
};

/** Up to 4 round steps that reach max. Counts never get steps between whole numbers. */
export function ticks(max, whole) {
    const rough = Math.max(max, whole ? 4 : 1) / 4;
    const power = 10 ** Math.floor(Math.log10(rough));
    let step = [1, 2, 2.5, 5, 10].map((n) => n * power).find((n) => n >= rough && (!whole || Number.isInteger(n)));

    return [0, 1, 2, 3, 4].map((i) => i * step).filter((tick, i) => i === 0 || (i - 1) * step < max || i === 1);
}

export function initLineChart(box) {
    const points = JSON.parse(box.dataset.points);
    const money = box.dataset.money;
    const isMoney = money !== undefined;
    const full = (n) => (isMoney ? money + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : n.toLocaleString('en-US'));
    const steps = ticks(Math.max(...points.flatMap((p) => [p.value, p.before])), !isMoney);
    const top = steps[steps.length - 1];
    const short = (n) => (top >= 10000 ? new Intl.NumberFormat('en-US', { notation: 'compact', maximumFractionDigits: 1 }).format(n) : n.toLocaleString('en-US'));

    const tip = document.createElement('div');
    tip.className = 'absolute z-10 pointer-events-none bg-ink text-white rounded-lg px-3 py-2 text-xs whitespace-nowrap shadow-lg';
    tip.hidden = true;
    const row = (color, value, label) => {
        const line = document.createElement('p');
        line.className = 'flex items-center gap-2';
        const key = document.createElement('span');
        key.className = `w-3 h-0.5 ${color}`;
        const number = document.createElement('strong');
        number.textContent = value;
        const name = document.createElement('span');
        name.className = 'text-white/70';
        name.textContent = label;
        line.append(key, number, name);

        return line;
    };

    let at = null;
    let draw;
    const show = (index) => {
        at = index;
        draw.cross.setAttribute('visibility', index === null ? 'hidden' : 'visible');
        tip.hidden = index === null;
        if (index === null) return;
        const point = points[index];
        const x = draw.x(index);
        draw.cross.setAttribute('transform', `translate(${x} 0)`);
        draw.dots[0].setAttribute('cy', draw.y(point.before));
        draw.dots[1].setAttribute('cy', draw.y(point.value));
        tip.replaceChildren(row('bg-accent', full(point.value), point.label), row('bg-white/50', full(point.before), point.before_label));
        tip.style.top = '0px';
        tip.style.left = `${x + 12 + tip.offsetWidth > box.clientWidth ? Math.max(0, x - 12 - tip.offsetWidth) : x + 12}px`;
    };

    const render = () => {
        const width = box.clientWidth;
        if (!width) return;
        const inner = { w: width - PAD.left - PAD.right, h: HEIGHT - PAD.top - PAD.bottom };
        const x = (i) => PAD.left + (points.length > 1 ? (i / (points.length - 1)) * inner.w : inner.w / 2);
        const y = (n) => PAD.top + inner.h - (n / top) * inner.h;
        box.querySelector('svg')?.remove();
        const svg = make('svg', { width, height: HEIGHT, class: 'block', tabindex: 0, role: 'img', 'aria-label': box.dataset.label });

        steps.forEach((step) => {
            make('line', { x1: PAD.left, x2: width - PAD.right, y1: y(step), y2: y(step), class: 'stroke-line', 'stroke-width': 1 }, svg);
            make('text', { x: PAD.left - 8, y: y(step) + 4, 'text-anchor': 'end', class: 'fill-muted text-[11px] tabular-nums' }, svg).textContent = short(step);
        });
        const every = Math.ceil(points.length / Math.max(2, Math.floor(inner.w / 58)));
        points.forEach((point, i) => {
            if (i % every || (i && x(i) > width - 40)) return;
            make('text', { x: x(i), y: HEIGHT - 6, 'text-anchor': i ? 'middle' : 'start', class: 'fill-muted text-[11px]' }, svg).textContent = point.label.split(' – ')[0];
        });

        const line = (key) => points.map((p, i) => `${i ? 'L' : 'M'}${x(i)} ${y(p[key])}`).join('');
        const stroke = { fill: 'none', 'stroke-width': 2, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' };
        make('path', { d: line('before'), class: 'stroke-[#7d8591]', ...stroke }, svg);
        make('path', { d: line('value'), class: 'stroke-accent-deep', ...stroke }, svg);

        const cross = make('g', { visibility: 'hidden' }, svg);
        make('line', { y1: PAD.top, y2: PAD.top + inner.h, class: 'stroke-ink/40', 'stroke-width': 1 }, cross);
        const dots = ['fill-[#7d8591]', 'fill-accent-deep'].map((color) => make('circle', { r: 4.5, class: `${color} stroke-white`, 'stroke-width': 2 }, cross));
        draw = { x, y, cross, dots };

        const nearest = (e) => {
            const left = e.clientX - svg.getBoundingClientRect().left - PAD.left;
            show(Math.min(points.length - 1, Math.max(0, Math.round((left / inner.w) * (points.length - 1) || 0))));
        };
        svg.addEventListener('pointermove', nearest);
        svg.addEventListener('pointerdown', nearest);
        svg.addEventListener('pointerleave', () => show(null));
        svg.addEventListener('focus', () => at === null && svg.matches(':focus-visible') && show(points.length - 1));
        svg.addEventListener('blur', () => show(null));
        svg.addEventListener('keydown', (e) => {
            const step = { ArrowLeft: -1, ArrowRight: 1 }[e.key];
            if (!step) return;
            e.preventDefault();
            show(Math.min(points.length - 1, Math.max(0, (at ?? points.length) + step)));
        });
        box.prepend(svg);
        show(null);
    };

    box.append(tip);
    render();
    let width = box.clientWidth;
    new ResizeObserver(() => {
        if (box.clientWidth !== width) {
            width = box.clientWidth;
            render();
        }
    }).observe(box);
}

export function initLineCharts(root = document) {
    root.querySelectorAll('[data-line-chart]').forEach(initLineChart);
}
