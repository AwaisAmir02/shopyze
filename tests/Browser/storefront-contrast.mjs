/*
 * Contrast of every visible text on the storefront against what is really
 * behind it, for the pages of an HTML snapshot:
 *
 *   php artisan storefront:html-snapshot <dir> --theme=boutique
 *   npm run contrast -- <dir> [minimum, default 5]
 *
 * Skipped: text over a photo or gradient, disabled controls and the payment
 * logos in the footer (their colors belong to those brands).
 */
import { openSnapshot } from './snapshot-pages.mjs';

const [dir, minimum = '5'] = process.argv.slice(2);
if (!dir) throw new Error('Usage: npm run contrast -- <snapshot dir> [minimum]');

// Runs in the page: [[contrast, text color, background, text], ...]
function readContrast() {
    const canvas = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
    const rgba = (color) => {
        canvas.clearRect(0, 0, 1, 1);
        canvas.fillStyle = color;
        canvas.fillRect(0, 0, 1, 1);
        const [r, g, b, a] = canvas.getImageData(0, 0, 1, 1).data;
        return [r, g, b, a / 255];
    };
    const over = ([r, g, b, a], base) => [r, g, b].map((value, i) => value * a + base[i] * (1 - a));
    const light = (color) => color.map((v) => (v /= 255) <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4).reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i], 0);
    const hex = (color) => '#' + color.map((v) => Math.round(v).toString(16).padStart(2, '0')).join('');

    const found = [];
    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    for (let node; (node = walker.nextNode());) {
        const text = node.textContent.trim();
        const el = node.parentElement;
        if (!text || /^[\p{Extended_Pictographic}\uFE0F\s]+$/u.test(text) || el.closest('script, style, template, :disabled, option, [class*="text-[#"]')) continue;
        const range = document.createRange();
        range.selectNodeContents(node);
        const box = range.getClientRects()[0];
        if (!box?.width || !el.checkVisibility({ visibilityProperty: true, opacityProperty: true })) continue;

        // What is painted under the text, nearest first, down to an opaque layer.
        const layers = document.elementsFromPoint(box.x + Math.min(box.width / 2, 20), box.y + box.height / 2);
        const own = layers.indexOf(el);
        if (own < 0) continue;
        const below = [];
        let picture = false;
        for (const layer of layers.slice(own)) {
            const style = getComputedStyle(layer);
            if (style.backgroundImage !== 'none' || layer.tagName === 'IMG') { picture = true; break; }
            const color = rgba(style.backgroundColor);
            below.push(color);
            if (color[3] === 1) break;
        }
        if (picture) continue;
        const background = below.reverse().reduce((base, color) => over(color, base), [255, 255, 255]);
        const color = over(rgba(getComputedStyle(el).color), background);
        const [high, low] = [light(color), light(background)].sort((a, b) => b - a);
        found.push([(high + 0.05) / (low + 0.05), hex(color), hex(background), text.slice(0, 40)]);
    }
    return found;
}

const low = new Map();
let checked = 0;
let least = Infinity;
const pages = await openSnapshot(dir, {}, async (tab, page) => {
    const height = await tab.evaluate(() => {
        // elementsFromPoint() passes over elements that ignore the pointer.
        const style = document.createElement('style');
        style.textContent = '* { pointer-events: auto !important; }';
        document.head.append(style);
        return document.documentElement.scrollHeight;
    });
    await tab.setViewportSize({ width: 1280, height: Math.max(900, height) });
    for (const [contrast, color, background, text] of await tab.evaluate(readContrast)) {
        checked++;
        least = Math.min(least, contrast);
        const key = `${color} on ${background}`;
        if (contrast < Number(minimum) && !low.has(key)) low.set(key, `${contrast.toFixed(2)}  ${key}  "${text}" (${page})`);
    }
});

for (const line of [...low.values()].sort()) console.log(line);
console.log(`Checked ${checked} texts on ${pages} page(s): lowest contrast ${least.toFixed(2)}, ${low.size} color pair(s) under ${minimum}.`);
process.exitCode = low.size ? 1 : 0;
