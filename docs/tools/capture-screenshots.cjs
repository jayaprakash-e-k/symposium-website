#!/usr/bin/env node
/*
 * Captures the screenshots used in docs/ from a running copy of the app with the demo data.
 *
 *   php artisan db:seed --class=DemoSeeder          # once, on a local database
 *   REQUIRE_TWO_FACTOR_ROLES= php artisan serve --port=8099 --no-reload
 *   node docs/tools/capture-screenshots.cjs [name-filter]
 *
 * Environment:
 *   PLAYWRIGHT_MODULE    module or path to require (default "playwright-core"; `npx playwright install chromium`)
 *   PLAYWRIGHT_CHROMIUM  path to a Chromium / chrome-headless-shell binary (default: Playwright's own)
 *   DOCS_BASE_URL        default http://127.0.0.1:8099
 *   DOCS_PASSWORD        demo password (default Test@1234)
 *   DOCS_ADMIN, DOCS_COORDINATOR, DOCS_DEPT_ADMIN, DOCS_PARTICIPANT, DOCS_PAPER_AUTHOR  sign-in e-mails
 *   DOCS_KEEP_PNG=1      keep the PNG next to each WebP
 *
 * Nothing is saved or submitted: shots only open pages, forms and modals.
 */
const fs = require('fs');
const path = require('path');
const { spawnSync } = require('child_process');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright-core');

const BASE = (process.env.DOCS_BASE_URL || 'http://127.0.0.1:8099').replace(/\/$/, '');
const OUT = path.resolve(__dirname, '..', 'images');
const PASSWORD = process.env.DOCS_PASSWORD || 'Test@1234';
// Docs-only accounts from `php artisan db:seed --class=DocsAccountsSeeder` (never on a live site).
const DOCS_ACCOUNTS_PASSWORD = process.env.DOCS_ACCOUNTS_PASSWORD || 'Docs@12345';
// The seeder prints DOCS_TOTP_SECRET for docs-2fa@example.com; needed for the twoFactor shots.
const TOTP_SECRET = process.env.DOCS_TOTP_SECRET || '';
// Optional second server started with REQUIRE_TWO_FACTOR_ROLES=admin, for the "set up required" screen.
const ENFORCED_BASE = (process.env.DOCS_ENFORCED_BASE_URL || '').replace(/\/$/, '');
const ACCOUNTS = {
    admin: process.env.DOCS_ADMIN || 'office@example.com',
    coordinator: process.env.DOCS_COORDINATOR || 'coord.debug@example.com',
    deptAdmin: process.env.DOCS_DEPT_ADMIN || 'hod.it@example.com',
    participant: process.env.DOCS_PARTICIPANT || 'student91@example.com',
    paperAuthor: process.env.DOCS_PAPER_AUTHOR || 'student62@example.com',
    superAdmin: { email: process.env.DOCS_SUPER_ADMIN || 'docs-admin@example.com', password: DOCS_ACCOUNTS_PASSWORD },
    twoFactor: { email: process.env.DOCS_TWO_FACTOR || 'docs-2fa@example.com', password: DOCS_ACCOUNTS_PASSWORD, totp: true },
    // Signs in on the enforced server as an Administrator without 2FA.
    enforcedAdmin: { email: process.env.DOCS_ADMIN || 'office@example.com', password: PASSWORD, base: 'enforced' },
};
const VIEWPORTS = { desktop: { width: 1440, height: 900 }, mobile: { width: 390, height: 844 } };

const SHOTS = require('./shots.cjs');

/* ---------- helpers ---------- */

function locate(page, target) {
    if (typeof target === 'string') {
        return page.locator(target).first();
    }
    if (target.role) {
        return page.getByRole(target.role, { name: target.name, exact: target.exact ?? false }).nth(target.nth ?? 0);
    }
    if (target.text) {
        return page.getByText(target.text, { exact: target.exact ?? false }).nth(target.nth ?? 0);
    }
    if (target.label) {
        return page.getByLabel(target.label, { exact: target.exact ?? false }).nth(target.nth ?? 0);
    }
    throw new Error('Unknown target ' + JSON.stringify(target));
}

/** RFC 6238 code (30 s, 6 digits, SHA-1) from a base32 secret. */
function totp(secret, offset = 0) {
    const crypto = require('crypto');
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    let bits = '';
    for (const char of secret.replace(/=+$/, '').toUpperCase()) bits += alphabet.indexOf(char).toString(2).padStart(5, '0');
    const key = Buffer.from(bits.match(/.{8}/g).map((b) => parseInt(b, 2)));
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000) + offset));
    const hmac = crypto.createHmac('sha1', key).update(counter).digest();
    const pos = hmac[hmac.length - 1] & 0xf;
    return String((hmac.readUInt32BE(pos) & 0x7fffffff) % 1000000).padStart(6, '0');
}

function accountFor(account) {
    return typeof account === 'string' ? { email: account, password: PASSWORD } : account;
}

function baseFor(account) {
    if (accountFor(account).base === 'enforced') {
        if (!ENFORCED_BASE) throw new Error('Set DOCS_ENFORCED_BASE_URL for the enforced-2FA shots.');
        return ENFORCED_BASE;
    }
    return BASE;
}

/** Fills the sign-in form; stops at the two-factor challenge when stopAtChallenge is set. */
async function signIn(context, account, { stopAtChallenge = false } = {}) {
    const { email, password, totp: usesTotp } = accountFor(account);
    const page = await context.newPage();
    await page.goto(baseFor(account) + '/login');
    await page.fill('input[name=email]', email);
    await page.fill('input[name=password]', password);
    await page.locator('form button[type=submit]').first().click();
    await page.waitForURL((url) => !url.pathname.endsWith('/login'), { timeout: 20000 });
    if (page.url().includes('two-factor-challenge')) {
        if (stopAtChallenge) return page;
        if (!usesTotp || !TOTP_SECRET) {
            throw new Error(`${email} has two-factor authentication on; set DOCS_TOTP_SECRET or use another account.`);
        }
        await page.locator('input[name=code]').first().fill(totp(TOTP_SECRET));
        await page.locator('form button[type=submit]').first().click();
        await page.waitForURL((url) => !url.pathname.includes('two-factor-challenge'), { timeout: 20000 });
    }
    await page.close();
    return null;
}

/** Makes scroll-reveal content visible and hides things that change between runs. */
async function settle(page) {
    await page.addStyleTag({
        content: `
            [data-reveal], [data-split] > span { opacity: 1 !important; transform: none !important; transition: none !important; }
            .animate-marquee, .animate-spin-slow { animation-play-state: paused !important; }
            *::-webkit-scrollbar { display: none; }
            .fi-no-notification, [data-docs-hide] { display: none !important; }
        `,
    });
    await page.evaluate(() => document.querySelectorAll('[data-reveal]').forEach((el) => el.classList.add('is-visible')));
    await page.waitForTimeout(400);
}

async function runStep(page, step) {
    if (step.goto) await page.goto(BASE + step.goto, { waitUntil: 'networkidle' });
    if (step.click) await locate(page, step.click).click();
    if (step.hover) await locate(page, step.hover).hover();
    if (step.fill) await locate(page, step.fill[0]).fill(step.fill[1]);
    if (step.press) await page.keyboard.press(step.press);
    if (step.scroll) await locate(page, step.scroll).scrollIntoViewIfNeeded();
    if (step.scrollTo !== undefined) await page.evaluate((y) => window.scrollTo(0, y), step.scrollTo);
    if (step.eval) await page.evaluate(step.eval);
    if (step.waitFor) await locate(page, step.waitFor).waitFor({ state: 'visible', timeout: 15000 });
    await page.waitForTimeout(step.wait ?? 600);
}

/** Blurs fields that might hold keys or secrets. */
async function mask(page, targets) {
    for (const target of targets) {
        const handles = await page.locator(typeof target === 'string' ? target : 'xx').elementHandles();
        for (const handle of handles) {
            await handle.evaluate((el) => { el.style.filter = 'blur(6px)'; });
        }
    }
}

/** Draws numbered highlight boxes (position: fixed, viewport coordinates). */
async function annotate(page, annotations) {
    const boxes = [];
    for (const [index, item] of annotations.entries()) {
        const locator = locate(page, item.target);
        const box = await locator.boundingBox();
        if (!box) {
            console.warn(`  ! annotation ${index + 1} not found: ${JSON.stringify(item.target)}`);
            continue;
        }
        boxes.push({ ...box, n: item.n ?? index + 1, label: item.label ?? null, side: item.side ?? 'left', pad: item.pad ?? 6 });
    }

    await page.evaluate((list) => {
        const layer = document.createElement('div');
        layer.setAttribute('data-docs-overlay', '');
        layer.style.cssText = 'position:fixed;inset:0;pointer-events:none;z-index:2147483647;';
        const vw = window.innerWidth;
        const vh = window.innerHeight;
        for (const b of list) {
            const outline = document.createElement('div');
            outline.style.cssText = `position:absolute;left:${b.x - b.pad}px;top:${b.y - b.pad}px;width:${b.width + b.pad * 2}px;height:${b.height + b.pad * 2}px;`
                + 'border:3px solid #4f46e5;border-radius:12px;box-shadow:0 0 0 4px rgba(79,70,229,.18),0 8px 24px rgba(79,70,229,.25);';
            layer.appendChild(outline);

            const size = 30;
            let left = b.side === 'right' ? b.x + b.width + b.pad - size / 2 : b.x - b.pad - size / 2;
            let top = b.y - b.pad - size / 2;
            left = Math.max(4, Math.min(vw - size - 4, left));
            top = Math.max(4, Math.min(vh - size - 4, top));
            const badge = document.createElement('div');
            badge.textContent = String(b.n);
            badge.style.cssText = `position:absolute;left:${left}px;top:${top}px;width:${size}px;height:${size}px;border-radius:999px;background:#4f46e5;color:#fff;`
                + 'font:700 15px/30px system-ui,sans-serif;text-align:center;box-shadow:0 0 0 3px #fff,0 4px 12px rgba(0,0,0,.25);';
            layer.appendChild(badge);

            if (b.label) {
                const pill = document.createElement('div');
                pill.textContent = b.label;
                pill.style.cssText = `position:absolute;left:${Math.min(vw - 260, left + size + 6)}px;top:${top + 2}px;max-width:250px;padding:4px 10px;border-radius:999px;`
                    + 'background:#111113;color:#fff;font:600 12px/18px system-ui,sans-serif;white-space:nowrap;box-shadow:0 4px 12px rgba(0,0,0,.2);';
                layer.appendChild(pill);
            }
        }
        document.body.appendChild(layer);
    }, boxes);
}

async function clipFor(page, shot) {
    if (!shot.clip) return undefined;
    if (shot.clip.selector) {
        const box = await locate(page, shot.clip.selector).boundingBox();
        if (!box) return undefined;
        const pad = shot.clip.pad ?? 16;
        const vp = page.viewportSize();
        const x = Math.max(0, box.x - pad);
        const y = Math.max(0, box.y - pad);
        return { x, y, width: Math.min(vp.width - x, box.width + pad * 2), height: Math.min(vp.height - y, box.height + pad * 2) };
    }
    return shot.clip;
}

function toWebp(png, webp) {
    const php = "$i=imagecreatefrompng($argv[1]); imagepalettetotruecolor($i); imagewebp($i,$argv[2],82); imagedestroy($i);";
    const result = spawnSync('php', ['-r', php, png, webp], { stdio: 'inherit' });
    if (result.status !== 0) throw new Error('WebP conversion failed for ' + png);
    if (!process.env.DOCS_KEEP_PNG) fs.unlinkSync(png);
}

/* ---------- main ---------- */

(async () => {
    const filter = process.argv[2] ? new RegExp(process.argv[2]) : null;
    const shots = SHOTS.filter((s) => !filter || filter.test(s.name));
    fs.mkdirSync(OUT, { recursive: true });

    const browser = await chromium.launch(process.env.PLAYWRIGHT_CHROMIUM ? { executablePath: process.env.PLAYWRIGHT_CHROMIUM } : {});
    const contexts = {};
    const contextFor = async (role, viewport) => {
        const key = role + ':' + viewport;
        if (!contexts[key]) {
            const isMobile = viewport === 'mobile';
            contexts[key] = await browser.newContext({ viewport: VIEWPORTS[viewport], deviceScaleFactor: isMobile ? 2 : 1, isMobile, hasTouch: isMobile, colorScheme: 'light', locale: 'en-IN', timezoneId: 'Asia/Kolkata' });
            if (role !== 'guest') await signIn(contexts[key], ACCOUNTS[role]);
        }
        return contexts[key];
    };

    let failures = 0;
    for (const shot of shots) {
        // challenge: true opens a fresh context and stops at the two-factor challenge page.
        const context = shot.challenge
            ? await browser.newContext({ viewport: VIEWPORTS[shot.viewport ?? 'desktop'], colorScheme: 'light', locale: 'en-IN', timezoneId: 'Asia/Kolkata' })
            : await contextFor(shot.as ?? 'guest', shot.viewport ?? 'desktop');
        const page = shot.challenge ? await signIn(context, ACCOUNTS[shot.as], { stopAtChallenge: true }) : await context.newPage();
        try {
            if (!shot.challenge) {
                await page.goto(baseFor(ACCOUNTS[shot.as] ?? 'guest') + shot.url, { waitUntil: 'networkidle', timeout: 45000 });
            }
            await settle(page);
            for (const step of shot.steps ?? []) await runStep(page, step);
            await settle(page);
            if (shot.mask) await mask(page, shot.mask);
            if (shot.annotate) await annotate(page, shot.annotate);
            const png = path.join(OUT, shot.name + '.png');
            fs.mkdirSync(path.dirname(png), { recursive: true });
            await page.screenshot({ path: png, fullPage: Boolean(shot.fullPage), clip: await clipFor(page, shot), timeout: 60000 });
            toWebp(png, png.replace(/\.png$/, '.webp'));
            console.log('✓', shot.name);
        } catch (error) {
            failures++;
            console.error('✗', shot.name, '-', error.message.split('\n')[0]);
        } finally {
            await page.close();
            if (shot.challenge) await context.close();
        }
    }

    await browser.close();
    process.exit(failures ? 1 : 0);
})();
