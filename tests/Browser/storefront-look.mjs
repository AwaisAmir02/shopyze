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
import path from 'node:path';
import { chromium } from 'playwright-core';

const [dir, flag] = process.argv.slice(2);
if (!dir) throw new Error('Usage: npm run look -- <snapshot dir> [--compare]');
const compare = flag === '--compare';
const build = path.resolve(import.meta.dirname, '../../public/build');
const manifest = JSON.parse(fs.readFileSync(`${build}/manifest.json`, 'utf8'));
const css = fs.readFileSync(`${build}/${manifest['resources/css/app.css'].file}`, 'utf8');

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

const pages = fs.readdirSync(dir).filter((file) => file.endsWith('.html')).map((file) => file.slice(0, -5));
if (!pages.length) throw new Error(`No snapshot in ${dir}.`);
const browser = await chromium.launch({ channel: 'chrome' });
const context = await browser.newContext({ viewport: { width: 1280, height: 900 }, javaScriptEnabled: false, reducedMotion: 'reduce' });
const queue = [...pages];
const different = [];
let elements = 0;

async function work() {
    const tab = await context.newPage();
    let html;
    await tab.route('**/*', (route) => {
        const url = route.request().url();
        if (url === 'http://store.test/') return route.fulfill({ contentType: 'text/html; charset=utf-8', body: html });
        return url.endsWith('/build/assets/app.css') ? route.fulfill({ contentType: 'text/css', body: css }) : route.abort();
    });
    for (let page; (page = queue.shift());) {
        // The .new file is there when the HTML itself has changed.
        const current = compare && fs.existsSync(`${dir}/${page}.html.new`) ? `${dir}/${page}.html.new` : `${dir}/${page}.html`;
        // The page may link the build on any host; load it from here.
        html = fs.readFileSync(current, 'utf8').replace(/https?:\/\/[^"'/]+\/build\//g, '/build/');
        await tab.goto('http://store.test/');
        const look = await tab.evaluate(readLook);
        elements += Object.keys(look).length;
        if (html.includes('/build/assets/app.css') && !look['html > body:2'].includes('margin: 0px')) throw new Error(`${page}: the CSS build did not load.`);

        const file = `${dir}/${page}.look.json`;
        if (!compare) {
            fs.writeFileSync(file, JSON.stringify(look));
            continue;
        }
        const before = JSON.parse(fs.readFileSync(file, 'utf8'));
        const changes = [...new Set([...Object.keys(before), ...Object.keys(look)])].flatMap((name) => {
            if (!before[name] || !look[name]) return [`${name}: ${look[name] ? 'added' : 'removed'}`];
            return look[name].flatMap((value, i) => (value === before[name][i] ? [] : [`${name}\n      ${before[name][i]}  ->  ${value.split(': ').slice(1).join(': ')}`]));
        });
        if (changes.length) different.push([page, changes]);
    }
}
await Promise.all(Array.from({ length: 6 }, work));
await browser.close();

for (const [page, changes] of different) {
    console.log(`Different: ${page} (${changes.length})\n    ${changes.slice(0, 5).join('\n    ')}`);
}
console.log(`${compare ? 'Compared' : 'Saved'} the look of ${elements} elements on ${pages.length} page(s)${compare ? `: ${different.length} page(s) different` : ''}.`);
process.exitCode = different.length ? 1 : 0;
