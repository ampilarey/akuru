/**
 * Does charging stay off until the office sets prices, and does a paying
 * workspace see previews, its usage and the price — on a phone, in Dhivehi?
 * (Akuru Curriculum S10, CURRICULUM_BUILD_SPEC §12, STATUS §5vt.)
 *
 * At 390 × 844 under /dv the system admin opens a workspace for the walk
 * (exempt, as every office-opened workspace is) and a course with a subject:
 * the subject's Documents tab carries no preview note. The admin types the
 * prices on the settings page, turns charging on and makes the workspace
 * paying on the office list: Documents now says previews; Usage lists the
 * course as previews only with the card and wallet buttons; an empty wallet
 * buys nothing. The office's billing page says charging is on. A guest sees
 * the public page with sign-up closed. Every page reads right to left,
 * starts on the first screen, controls are thumb-sized, nothing scrolls
 * sideways; /en reads left to right. Last, the prices go back to empty and
 * off, and the walk's workspace is suspended.
 *
 *   node scripts/smoke/curriculum-billing.mjs
 *
 * Environment: SMOKE_BASE_URL, SMOKE_STAFF, SMOKE_PASSWORD, SMOKE_CHROMIUM, SMOKE_SHOTS.
 */
import { execFileSync } from 'node:child_process';
import { chromium } from 'playwright';

const BASE = process.env.SMOKE_BASE_URL ?? 'http://127.0.0.1:8000';
const STAFF = process.env.SMOKE_STAFF ?? 'superadmin@akuru.edu.mv';
const PASSWORD = process.env.SMOKE_PASSWORD ?? 'password';
const SHOTS = process.env.SMOKE_SHOTS ?? null;
const results = [];
const problems = [];
const check = (step, ok, detail = '') => results.push([step, ok, detail]);

const browser = await chromium.launch({
    args: ['--no-first-run', '--disable-background-networking'],
    ...(process.env.SMOKE_CHROMIUM ? { executablePath: process.env.SMOKE_CHROMIUM } : {}),
});
const sideways = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
const settle = (page) => page.waitForLoadState('networkidle');
const firstScreen = async (locator) => (await locator.count()) === 1 && (await locator.boundingBox()).y < 844;
const small = (page) => page.locator('main button, main select, main a.btn-secondary, main a.btn-primary').evaluateAll((els) => els.filter((e) => e.offsetParent && e.getBoundingClientRect().height < 40).map((e) => e.innerText || e.getAttribute('aria-label')));
const saved = async (page) => {
    await page.locator('[data-testid="flash-success"]').waitFor({ timeout: 15000 }).catch(() => {});
    await settle(page);
};
let row = null;
// A form's endpoint, posted from the page with its CSRF token, as the page's own forms do.
const post = (page, url, data) => page.evaluate(async ([u, d]) => {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const r = await fetch(u, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'text/html', 'X-CSRF-TOKEN': token }, body: JSON.stringify(d), redirect: 'manual' });
    return r.status;
}, [url, data]);
const props = (page) => page.evaluate(() => window.history.state?.page?.props ?? {});
const prices = (page, on) => post(page, `${BASE}/dv/admin/settings/office/curriculum`, { group: 'prices', values: on
    ? { billing_enabled: true, price_course_year: 1500, allowance_tokens: 100000, topup_price: 200, topup_tokens: 50000 }
    : { billing_enabled: false, price_course_year: 0, allowance_tokens: 0, topup_price: 0, topup_tokens: 0 } });
let page = null;
try {
    page = await (await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true })).newPage();
    page.on('pageerror', (e) => problems.push(`page error: ${String(e).slice(0, 140)}`));
    page.on('response', (r) => { if (r.status() >= 500) problems.push(`HTTP ${r.status()} ${r.url()}`); });
    page.on('dialog', (d) => d.accept());
    await page.goto(`${BASE}/dv/login`, { waitUntil: 'networkidle' });
    await page.fill('input[name="identifier"]', STAFF);
    await page.fill('input[name="password"]', PASSWORD);
    await page.locator('form[action$="/login"] button[type="submit"]').first().click();
    await page.waitForURL((u) => !String(u).includes('/login'), { timeout: 20000 });

    await page.goto(`${BASE}/dv/admin/curriculum`, { waitUntil: 'networkidle' });
    const name = `Walk Billing ${Date.now()}`;
    await page.fill('[data-testid="workspace-name"]', name);
    await page.fill('[data-testid="workspace-owner"]', STAFF);
    await page.locator('[data-testid="workspace-create"]').click();
    await saved(page);
    row = page.locator('[data-testid^="workspace-walk-billing-"]', { hasText: name });
    await page.goto(`${BASE}/dv/curriculum/courses`, { waitUntil: 'networkidle' });
    await page.fill('[data-testid="course-title"]', 'ޝަރީޢާގެ ޑިޕްލޮމާ');
    await page.locator('[data-testid="course-create"]').click();
    await page.waitForURL(/\/curriculum\/courses\/\d+$/, { timeout: 15000 });
    await settle(page);
    const courseUrl = page.url();
    await page.fill('[data-testid="subject-name"]', 'ތަޙުޤީޤުގެ އުސޫލު');
    await page.fill('[data-testid="subject-code"]', 'BIL101');
    await page.fill('[data-testid="subject-credits"]', '15');
    await page.locator('[data-testid="subject-create"]').click();
    await page.waitForURL(/\/curriculum\/subjects\/\d+$/, { timeout: 15000 });
    await settle(page);
    const subjectUrl = page.url();
    await page.goto(`${subjectUrl}?tab=documents`, { waitUntil: 'networkidle' });
    check('/dv with charging off, the Documents tab carries no preview note', await page.locator('[data-testid="documents-preview"]').count() === 0);

    // The office sets prices, turns charging on and makes the workspace paying.
    await page.goto(`${BASE}/dv/admin/settings/office/curriculum`, { waitUntil: 'networkidle' });
    check('/dv the settings page has the prices group, empty', await page.locator('[data-testid="knobs-group-prices"]').count() === 1 && (await props(page)).groups.find((g) => g.key === 'prices').knobs.every((k) => !k.value));
    await prices(page, true);
    await page.goto(`${BASE}/dv/admin/curriculum`, { waitUntil: 'networkidle' });
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/billing$/.test(new URL(r.url()).pathname)), row.locator('[data-testid^="workspace-paying-"]').click()]);
    await row.locator('[data-testid^="workspace-paying-"][data-paying="yes"]').waitFor({ timeout: 15000 }).catch(() => {});
    check('/dv the office list makes the workspace paying', await row.locator('[data-testid^="workspace-paying-"]').getAttribute('data-paying') === 'yes');

    await page.goto(`${subjectUrl}?tab=documents`, { waitUntil: 'networkidle' });
    check('/dv now the Documents tab says documents come out as previews', await page.locator('[data-testid="documents-preview"]').count() === 1);
    await page.goto(`${BASE}/dv/curriculum/usage`, { waitUntil: 'networkidle' });
    check('/dv Usage starts on the first screen, right to left, nothing sideways',
        await firstScreen(page.locator('[data-phone-main][data-testid="usage"]')) && await page.evaluate(() => document.documentElement.dir) === 'rtl' && await sideways(page) <= 1);
    const course = page.locator('tr[data-testid^="usage-course-"]').first();
    check('/dv the course shows as previews only, with the card and wallet buttons', await course.getAttribute('data-paid') === 'no' && await course.locator('[data-testid^="buy-card-"]').count() === 1 && await course.locator('[data-testid^="buy-wallet-"]').count() === 1);
    check('/dv every control is thumb-sized', (await small(page)).length === 0, (await small(page)).join(' | '));
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s10-usage-dv.png`, fullPage: true });
    await course.locator('[data-testid^="buy-wallet-"]').click();
    await settle(page);
    check('/dv an empty wallet buys nothing', (await props(page)).entitlements.filter((e) => e.status === 'paid').length === 0 && await course.getAttribute('data-paid') === 'no');

    await page.goto(`${BASE}/dv/admin/curriculum/billing`, { waitUntil: 'networkidle' });
    check('/dv the office billing page says charging is on, first screen, nothing sideways',
        await page.locator('[data-testid="billing-office"]').getAttribute('data-charging') === 'yes' && await firstScreen(page.locator('[data-phone-main][data-testid="billing-office"]')) && await sideways(page) <= 1);
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s10-office-dv.png`, fullPage: true });

    // C4: the office refunds a wallet purchase to the wallet; the row says refunded.
    const courseId = new URL(courseUrl).pathname.split('/').pop();
    const purchase = execFileSync('php', ['scripts/smoke/fixtures/curriculum-wallet-purchase.php', courseId]).toString().trim();
    await page.goto(`${BASE}/dv/admin/curriculum/billing`, { waitUntil: 'networkidle' });
    const bought = page.locator(`[data-testid="billing-row-${purchase}"]`);
    check('/dv a paid wallet purchase offers a thumb-sized refund button', await bought.getAttribute('data-status') === 'paid' && (await small(page)).length === 0, (await small(page)).join(' | '));
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/refund$/.test(new URL(r.url()).pathname)), bought.locator('[data-testid^="billing-refund-"]').click()]);
    await page.locator(`[data-testid="billing-row-${purchase}"][data-status="refunded"]`).waitFor({ timeout: 15000 }).catch(() => {});
    check('/dv refunding it marks it refunded and takes the button away, nothing sideways',
        await bought.getAttribute('data-status') === 'refunded' && await bought.locator('[data-testid^="billing-refund-"]').count() === 0 && await sideways(page) <= 1);
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/c4-refund-dv.png`, fullPage: true });

    await page.goto(`${BASE}/en/curriculum/usage`, { waitUntil: 'networkidle' });
    check('/en Usage reads left to right, in English, nothing sideways',
        await page.evaluate(() => document.documentElement.dir) === 'ltr' && (await page.locator('[data-testid="usage"]').innerText()).includes('Filling in and previews are free') && await sideways(page) <= 1);

    // A guest.
    const guest = await (await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true })).newPage();
    await guest.goto(`${BASE}/dv/curriculum`, { waitUntil: 'networkidle' });
    check('/dv a guest sees the public page with the price, sign-up closed, first screen, nothing sideways',
        await firstScreen(guest.locator('[data-phone-main][data-testid="curriculum-public"]')) && await guest.locator('[data-testid="public-price"]').count() === 1
        && await guest.locator('[data-testid="signup-closed"]').count() === 1 && await sideways(guest) <= 1);
    if (SHOTS) await guest.screenshot({ path: `${SHOTS}/s10-public-dv.png`, fullPage: true });
    await guest.context().close();
} catch (e) {
    problems.push(String(e).slice(0, 300));
} finally {
    try {
        if (page) {
            await page.goto(`${BASE}/dv/admin/curriculum`, { waitUntil: 'networkidle' });
            await prices(page, false);
        }
    } catch (e) {
        problems.push(`prices off: ${String(e).slice(0, 200)}`);
    }
    // Clean up: suspend the walk's workspace, so the system admin holds one workspace again.
    try {
        if (row) {
            await page.goto(`${BASE}/dv/admin/curriculum`, { waitUntil: 'networkidle' });
            await row.locator('[data-testid^="workspace-suspend-"]').click();
            await page.locator(`[data-testid="${await row.getAttribute('data-testid')}"][data-status="suspended"]`).waitFor({ timeout: 15000 }).catch(() => {});
            check('/dv the office suspends the walk\'s workspace', await row.getAttribute('data-status') === 'suspended');
        }
    } catch (e) {
        problems.push(`clean-up: ${String(e).slice(0, 200)}`);
    }
    await browser.close();
}
for (const problem of problems) check(problem, false);
let passed = 0;
for (const [step, ok, detail] of results) {
    if (ok) passed++;
    console.log(`${ok ? 'ok  ' : 'FAIL'} ${step}${!ok && detail ? ` — ${detail}` : ''}`);
}
console.log(`\n${passed}/${results.length} steps passed`);
process.exit(passed === results.length ? 0 : 1);
