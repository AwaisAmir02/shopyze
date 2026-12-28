/*
 * What the CSS makes of a storefront: opens every page saved by
 * "php artisan storefront:html-snapshot <dir>" in Chrome with the current
 * CSS build, and saves (or compares) the colors, fonts, borders, corners,
 * shadows, spacing and size every element really gets.
 *
 *   php artisan storefront:html-snapshot <dir>  && npm run look -- <dir>
 *   ... change code, npm run build ...
 *   php artisan storefront:html-snapshot <dir> --compare
 *   npm run look -- <dir> --compare
 *
 * Needs Google Chrome. Images and web fonts are not loaded, so nothing
 * depends on the network.
 */
import fs from 'node:fs';
import { openSnapshot } from './snapshot-pages.mjs';

const [dir, flag] = process.argv.slice(2);
if (!dir) throw new Error('Usage: npm run look -- <snapshot dir> [--compare]');
const compare = flag === '--compare';
// Runs in the page: { "html > body:2 > a:1": ["color: rgb(0, 0, 0)", ...] }
function readLook() {
    const props = ['color', 'backgroundColor', 'backgroundImage', 'borderColor', 'borderWidth', 'borderRadius', 'boxShadow', 'fontFamily', 'fontSize',
        'fontWeight', 'letterSpacing', 'lineHeight', 'textTransform', 'textAlign', 'display', 'opacity', 'padding', 'margin', 'width', 'height'];
    const look = {};
    const visit = (el, name) => {
        const style = getComputedStyle(el);
        look[name] = props.map((prop) => `${prop}: ${style[prop]}`);
        [...el.children].forEach((child, i) => {
            if (!['HEAD', 'SCRIPT', 'STYLE', 'TEMPLATE'].includes(child.tagName) && !(child instanceof SVGElement && el instanceof SVGElement)) {
                visit(child, `${name} > ${child.tagName.toLowerCase()}:${i + 1}`);
            }
        });
    };
    document.getAnimations().forEach((animation) => animation.cancel());
    visit(document.documentElement, 'html');
    return look;
}

const different = [];
let elements = 0;

const pages = await openSnapshot(dir, { changed: compare }, async (tab, page, html) => {
    const look = await tab.evaluate(readLook);
    elements += Object.keys(look).length;
    if (html.includes('/build/assets/app.css') && !look['html > body:2'].includes('margin: 0px')) {
        throw new Error(`${page}: the CSS build did not load.`);
    }

    const file = `${dir}/${page}.look.json`;
    if (!compare) {
        fs.writeFileSync(file, JSON.stringify(look));
        return;
    }
    const before = JSON.parse(fs.readFileSync(file, 'utf8'));
    const changes = [...new Set([...Object.keys(before), ...Object.keys(look)])].flatMap((name) => {
        if (!before[name] || !look[name]) return [`${name}: ${look[name] ? 'added' : 'removed'}`];
        return look[name].flatMap((value, i) => (value === before[name][i] ? [] : [`${name}\n      ${before[name][i]}  ->  ${value.split(': ').slice(1).join(': ')}`]));
    });
    if (changes.length) different.push([page, changes]);
});

for (const [page, changes] of different) {
    console.log(`Different: ${page} (${changes.length})\n    ${changes.slice(0, 5).join('\n    ')}`);
}
console.log(`${compare ? 'Compared' : 'Saved'} the look of ${elements} elements on ${pages} page(s)${compare ? `: ${different.length} page(s) different` : ''}.`);
process.exitCode = different.length ? 1 : 0;
