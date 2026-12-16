// Compare host controls with no plugin CSS, and plugin UI with the 1.3.7 release.
// Both sides render in the same browser so OS fonts and Chrome updates cancel out.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright-core');

const controls = ['movie', 'video', 'tv-show'];
const fixture = `
<style>
    * { box-sizing: border-box }
    body { margin: 0; font: 16px/1.5 Arial; color: #222 }
    #host, #plugin { padding: 20px; background:white }
    #plugin { min-height: 320px }
    .movie { background: #eef }
    #playlists { display:flex; gap:10px; margin-top:20px }
    #playlists > div { flex:1 }
</style>
<section id="host">
    <div class="container container-md"><div class="row row-cols-3">
        <div class="col-6">Theme grid</div><div class="col-6">More</div>
    </div></div>
    <button class="btn btn-primary focus">Theme button</button>
    <div class="dropdown"><span class="dropdown-toggle">Theme menu</span>
        <div class="dropdown-menu"><span class="dropdown-item disabled">Visible item</span></div>
    </div>
</section>
<section id="plugin">
    <div class="movies columns-4"><div class="movies__inner">
        ${[1,2,3,4].map(n => '<div class="movie">Movie ' + n + '</div>').join('')}
    </div></div>
    <div id="playlists">${controls.map(type => `
        <div class="${type}-actions--link_add-to-playlist dropdown">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">+ Playlist</a>
            <div class="dropdown-menu"><a href="#" class="login-link">Sign in</a></div>
        </div>`).join('')}
    </div>
</section>`;

async function run() {
    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        const page = await browser.newPage();
        await page.route('**/*', route => route.abort());
        for (const width of [390, 1280]) {
            await page.setViewportSize({ width, height: 800 });
            for (const dir of ['ltr', 'rtl']) {
                for (const sheet of ['masvideos', 'twenty-nineteen', 'twenty-twenty']) {
                    const file = sheet + (dir === 'rtl' ? '-rtl' : '') + '.css';
                    const key = [sheet,dir,width].join('-');
                    for (const [label,root] of [['release','tests/js/release'],['candidate','.']]) {
                        await page.goto('about:blank');
                        await page.setContent('<html dir="' + dir + '"><body>' + fixture + '</body></html>');
                        for (const file of [require.resolve('jquery'), ...['popper','bootstrap-util','bootstrap-dropdown']
                            .map(name => 'assets/js/frontend/' + name + '.min.js')]) {
                            await page.addScriptTag({ path: file });
                        }
                        const host = page.locator('#host');
                        const plugin = page.locator('#plugin');
                        // Twenty Nineteen and Twenty Twenty animate the hover background for 150ms.
                        // Compare resting states, never two different frames of a transition.
                        // Compare each region in isolation. An overflowing unstyled menu can
                        // move the RTL scroll origin even though no host rule matched.
                        await plugin.evaluate(el => { el.hidden = true; });
                        await page.mouse.move(1, 1);
                        const reference = await host.screenshot({ animations: 'disabled' });
                        await page.addStyleTag({ path: path.join(root,'assets/css',file) });
                        if (label === 'candidate') {
                            const actual = await host.screenshot({ animations: 'disabled' });
                            if (!reference.equals(actual)) {
                                const dest = path.join(process.env.RUNNER_TEMP, 'css-review', key);
                                fs.writeFileSync(dest + '-host.png', reference);
                                fs.writeFileSync(dest + '-host-with-css.png', actual);
                                throw new Error(key + ' changed host controls');
                            }
                        }
                        await host.evaluate(el => { el.hidden = true; });
                        await plugin.evaluate(el => { el.hidden = false; });
                        const menus = page.locator('#playlists .dropdown-menu');
                        const toggles = page.locator('#playlists .dropdown-toggle');
                        for (let i=0; i<controls.length; i++) {
                            const menu = menus.nth(i);
                            assert(!await menu.isVisible(), key + ' menu starts open');
                            await toggles.nth(i).click();
                            await menu.waitFor({ state: 'visible', timeout: 2500 });
                            await page.mouse.move(1, 1);
                            await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(() => resolve()))));
                            if (i === 0) {
                                const png = await plugin.screenshot({ animations: 'disabled' });
                                const dest = path.join(process.env.RUNNER_TEMP, 'css-review', process.argv[2] + '-' + key + '-' + label + '.png');
                                fs.writeFileSync(dest, png);
                                if (label === 'candidate') {
                                    const baseline = fs.readFileSync(dest.replace('-candidate.png','-release.png'));
                                    assert(png.equals(baseline),
                                        key + ' grid or playlist appearance changed');
                                }
                            }
                            await toggles.nth(i).click();
                            assert(!await menu.isVisible(), key + ' menu failed to close');
                        }
                    }
                    console.log('PASS', key);
                }
            }
        }
    } finally {
        await browser.close();
    }
}
run().catch(error => { console.error(error); process.exitCode = 1; });
