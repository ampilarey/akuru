/**
 * Does the writing assistant stay out of sight until the office turns it on, and keep its key secret? On a phone, in Dhivehi.
 * (Akuru Curriculum S7, CURRICULUM_BUILD_SPEC §11, §12, STATUS §5vq, ADR-052.)
 *
 * At 390 × 844 under /dv the system admin opens the assistant screen from the
 * curriculum office: it says the assistant is off and no key is saved. They
 * choose Claude and type a synthetic test key; it is saved, the field
 * empties, and only its last four characters are shown — the page never
 * carries the key. The settings page lists the switches, all off. In a
 * workspace, a subject and a course render with no assistant control at
 * all, key or not, because the switch is off. Last, the key is forgotten,
 * the provider set back to nobody, and the walk's workspace suspended.
 *
 *   node scripts/smoke/curriculum-assistant.mjs
 *
 * Environment: SMOKE_BASE_URL, SMOKE_STAFF, SMOKE_PASSWORD, SMOKE_CHROMIUM, SMOKE_SHOTS.
 */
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
// A made-up key for the walk: never a real one.
const KEY = 'sk-walk-0000000000000000000000000000k9z2';
try {
    const page = await (await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true })).newPage();
    page.on('pageerror', (e) => problems.push(`page error: ${String(e).slice(0, 140)}`));
    page.on('response', (r) => { if (r.status() >= 500) problems.push(`HTTP ${r.status()} ${r.url()}`); });
    page.on('dialog', (d) => d.accept());
    await page.goto(`${BASE}/dv/login`, { waitUntil: 'networkidle' });
    await page.fill('input[name="identifier"]', STAFF);
    await page.fill('input[name="password"]', PASSWORD);
    await page.locator('form[action$="/login"] button[type="submit"]').first().click();
    await page.waitForURL((u) => !String(u).includes('/login'), { timeout: 20000 });

    await page.goto(`${BASE}/dv/admin/curriculum/assistant`, { waitUntil: 'networkidle' });
    check('/dv the assistant screen starts on the first screen, right to left, nothing sideways',
        await firstScreen(page.locator('[data-phone-main][data-testid="assistant-form"]')) && await page.evaluate(() => document.documentElement.dir) === 'rtl' && await sideways(page) <= 1);
    check('/dv it says the assistant is off', await page.locator('[data-testid="assistant-state"]').getAttribute('data-on') === 'no');
    await page.selectOption('[data-testid="assistant-provider"]', 'claude');
    await page.fill('[data-testid="assistant-key-claude"]', KEY);
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/assistant$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="assistant-save"]').click()]);
    await settle(page);
    await page.locator('[data-testid="assistant-key-state-claude"][data-saved="yes"]').waitFor({ timeout: 10000 }).catch(() => {});
    check('/dv a typed key is saved and shown only by its last four characters', (await page.locator('[data-testid="assistant-key-state-claude"]').innerText()).includes('k9z2')
        && await page.locator('[data-testid="assistant-key-claude"]').inputValue() === '');
    await page.reload({ waitUntil: 'networkidle' });
    check('/dv the page never carries the key itself', !(await page.content()).includes(KEY) && !JSON.stringify(await props(page)).includes(KEY));
    check('/dv every control is thumb-sized', (await small(page)).length === 0, (await small(page)).join(' | '));
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s7-assistant-dv.png`, fullPage: true });

    await page.locator('[data-testid="open-assistant-settings"]').click();
    await page.waitForURL(/settings\/office\/curriculum$/);
    await settle(page);
    const boxes = page.locator('main input[type="checkbox"]');
    check('/dv the settings page lists the switches, every one off', await boxes.count() === 7 && (await boxes.evaluateAll((els) => els.every((e) => !e.checked))) && await sideways(page) <= 1, String(await boxes.count()));

    // A workspace: no assistant control anywhere.
    await page.goto(`${BASE}/dv/admin/curriculum`, { waitUntil: 'networkidle' });
    const name = `Walk Assistant ${Date.now()}`;
    await page.fill('[data-testid="workspace-name"]', name);
    await page.fill('[data-testid="workspace-owner"]', STAFF);
    await page.locator('[data-testid="workspace-create"]').click();
    await saved(page);
    row = page.locator('[data-testid^="workspace-walk-assistant-"]', { hasText: name });
    await page.goto(`${BASE}/dv/curriculum/courses`, { waitUntil: 'networkidle' });
    await page.fill('[data-testid="course-title"]', 'ކަރިކިއުލަމް ޓެސްޓް');
    await page.locator('[data-testid="course-create"]').click();
    await page.waitForURL(/\/curriculum\/courses\/\d+$/, { timeout: 15000 });
    await settle(page);
    check('/dv a course offers no assistant, with a key saved but the switch off', (await props(page)).assistant?.length === 0 && await page.locator('[data-assistant]').count() === 0);
    await page.fill('[data-testid="subject-name"]', 'ޓެސްޓް މާއްދާ');
    await page.fill('[data-testid="subject-credits"]', '15');
    await page.locator('[data-testid="subject-create"]').click();
    await page.waitForURL(/\/curriculum\/subjects\/\d+$/, { timeout: 15000 });
    await settle(page);
    check('/dv nor does a subject', (await props(page)).assistant?.length === 0 && await page.locator('[data-assistant]').count() === 0);

    // Leave things as they were.
    await page.goto(`${BASE}/dv/admin/curriculum/assistant`, { waitUntil: 'networkidle' });
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/forget$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="assistant-forget-claude"]').click()]);
    await settle(page);
    await page.selectOption('[data-testid="assistant-provider"]', 'none');
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/assistant$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="assistant-save"]').click()]);
    await settle(page);
    await page.reload({ waitUntil: 'networkidle' });
    check('/dv forgetting the key removes it', await page.locator('[data-testid="assistant-key-state-claude"]').getAttribute('data-saved') === 'no');

    await page.goto(`${BASE}/en/admin/curriculum/assistant`, { waitUntil: 'networkidle' });
    check('/en the assistant screen reads left to right, in English, nothing sideways',
        await page.evaluate(() => document.documentElement.dir) === 'ltr' && (await page.locator('[data-testid="assistant-state"]').innerText()).includes('Switched off') && await sideways(page) <= 1);
} catch (e) {
    problems.push(String(e).slice(0, 300));
} finally {
    // Clean up: suspend the walk's workspace, so the system admin holds one workspace again.
    try {
        if (row) {
            const page = browser.contexts()[0].pages()[0];
            await page.goto(`${BASE}/dv/admin/curriculum`, { waitUntil: 'networkidle' });
            await row.locator('[data-testid^="workspace-suspend-"]').click();
            await page.locator('[data-testid="flash-success"]').waitFor({ timeout: 15000 }).catch(() => {});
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
