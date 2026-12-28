/* Opens the pages saved by "php artisan storefront:html-snapshot" in Chrome, with the current CSS build. */
import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright-core';

/**
 * Calls visit(tab, page, html) for every page of the snapshot and returns how
 * many there were. With changed, a page whose HTML has changed since the
 * snapshot opens in its new version (the .new file of --compare). Images and
 * web fonts are not loaded, so nothing depends on the network.
 */
export async function openSnapshot(dir, { changed = false } = {}, visit) {
    const build = path.resolve(import.meta.dirname, '../../public/build');
    const manifest = JSON.parse(fs.readFileSync(`${build}/manifest.json`, 'utf8'));
    const css = fs.readFileSync(`${build}/${manifest['resources/css/app.css'].file}`, 'utf8');

    const pages = fs.readdirSync(dir).filter((file) => file.endsWith('.html')).map((file) => file.slice(0, -5));
    if (!pages.length) throw new Error(`No snapshot in ${dir}.`);
    const queue = [...pages];
    const browser = await chromium.launch({ channel: 'chrome' });
    const context = await browser.newContext({ viewport: { width: 1280, height: 900 }, javaScriptEnabled: false, reducedMotion: 'reduce' });

    async function work() {
        const tab = await context.newPage();
        let html;
        await tab.route('**/*', (route) => {
            const url = route.request().url();
            if (url === 'http://store.test/') return route.fulfill({ contentType: 'text/html; charset=utf-8', body: html });
            return url.endsWith('/build/assets/app.css') ? route.fulfill({ contentType: 'text/css', body: css }) : route.abort();
        });
        for (let page; (page = queue.shift());) {
            const newer = `${dir}/${page}.html.new`;
            const file = changed && fs.existsSync(newer) ? newer : `${dir}/${page}.html`;
            // The page links the build on its store's host; load it from here.
            html = fs.readFileSync(file, 'utf8').replace(/https?:\/\/[^"'/]+\/build\//g, '/build/');
            await tab.goto('http://store.test/');
            await visit(tab, page, html);
        }
    }

    try {
        await Promise.all(Array.from({ length: 6 }, work));
    } finally {
        await browser.close();
    }

    return pages.length;
}
