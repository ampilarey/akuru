/**
 * Can a writer ask the assistant for help and keep only what they accept? On a phone, in Dhivehi.
 * (Akuru Curriculum S9, CURRICULUM_BUILD_SPEC §12, STATUS §5vs.)
 *
 * Needs the local walk stand-in (CURRICULUM_ASSISTANT_STAND_IN=1, which the
 * binding ignores on any site but local and testing) — no key, no provider.
 * At 390 × 844 under /dv the system admin switches the assistant and its
 * features on in the settings page, opens a workspace for the walk, and a
 * course with a subject. The subject's *Assistant* tab asks to improve the
 * synopsis: the answer arrives (through the queue) as a suggestion, is
 * corrected, accepted, and shows on Details. A check lists its findings;
 * a translation becomes the English reading copy (D5), listed on Documents.
 * The course's *Assistant* tab checks consistency. Every page reads right to
 * left, starts on the first screen, controls are thumb-sized, nothing
 * scrolls sideways; /en reads left to right. Last, the switches go back off
 * and the walk's workspace is suspended.
 *
 *   node scripts/smoke/curriculum-assist.mjs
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
const switches = async (page, on) => {
    await page.goto(`${BASE}/dv/admin/settings/office/curriculum`, { waitUntil: 'networkidle' });
    const boxes = page.locator('main form').first().locator('input[type="checkbox"]');
    for (let i = 0; i < await boxes.count(); i++) {
        if (await boxes.nth(i).isChecked() !== on) await boxes.nth(i).click();
    }
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /settings\/office\/curriculum$/.test(new URL(r.url()).pathname)), page.locator('main form').first().locator('button[type="submit"]').click()]);
    await settle(page);
};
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
    await switches(page, true);

    await page.goto(`${BASE}/dv/admin/curriculum`, { waitUntil: 'networkidle' });
    const name = `Walk Assist ${Date.now()}`;
    await page.fill('[data-testid="workspace-name"]', name);
    await page.fill('[data-testid="workspace-owner"]', STAFF);
    await page.locator('[data-testid="workspace-create"]').click();
    await saved(page);
    row = page.locator('[data-testid^="workspace-walk-assist-"]', { hasText: name });
    await page.goto(`${BASE}/dv/curriculum/courses`, { waitUntil: 'networkidle' });
    await page.fill('[data-testid="course-title"]', 'ޝަރީޢާގެ ޑިޕްލޮމާ');
    await page.locator('[data-testid="course-create"]').click();
    await page.waitForURL(/\/curriculum\/courses\/\d+$/, { timeout: 15000 });
    await settle(page);
    const courseUrl = page.url();
    await page.fill('[data-testid="subject-name"]', 'ތަޙުޤީޤުގެ އުސޫލު');
    await page.fill('[data-testid="subject-code"]', 'AST101');
    await page.fill('[data-testid="subject-credits"]', '15');
    await page.locator('[data-testid="subject-create"]').click();
    await page.waitForURL(/\/curriculum\/subjects\/\d+$/, { timeout: 15000 });
    await settle(page);
    const subjectUrl = page.url();

    // Improve the synopsis.
    await page.locator('[data-testid="tab-assistant"]').click();
    check('/dv the subject\'s Assistant tab starts on the first screen, right to left, nothing sideways',
        await firstScreen(page.locator('[data-phone-main][data-testid="subject-page-assistant"]')) && await page.evaluate(() => document.documentElement.dir) === 'rtl' && await sideways(page) <= 1);
    await page.locator('[data-testid="assist-improve-synopsis"]').click();
    await page.locator('[data-testid="assist-result"][data-status="done"]').waitFor({ timeout: 30000 });
    const suggestion = page.locator('[data-testid="assist-text"]');
    check('/dv the answer arrives as a suggestion, in Thaana, not yet saved', /[ހ-޿]/.test(await suggestion.inputValue()) && !(await props(page)).subject.synopsis);
    await suggestion.fill('މި މާއްދާއިން ދަރިވަރުންނަށް ތަޙުޤީޤުގެ އުސޫލުތައް ދަސްވެގެން ދާނެއެވެ.');
    check('/dv every control is thumb-sized', (await small(page)).length === 0, (await small(page)).join(' | '));
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s9-assist-dv.png`, fullPage: true });
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/accept$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="assist-accept"]').click()]);
    await settle(page);
    await page.goto(`${subjectUrl}?tab=details`, { waitUntil: 'networkidle' });
    check('/dv accepting it, as corrected, saves it to the synopsis', await page.locator('[data-testid="subject-synopsis"]').inputValue() === 'މި މާއްދާއިން ދަރިވަރުންނަށް ތަޙުޤީޤުގެ އުސޫލުތައް ދަސްވެގެން ދާނެއެވެ.');

    // A check, and a translation into the reading copy.
    await page.goto(`${subjectUrl}?tab=assistant`, { waitUntil: 'networkidle' });
    await page.locator('[data-testid="assist-check"]').click();
    await page.locator('[data-testid="assist-findings"]').waitFor({ timeout: 30000 }).catch(() => {});
    check('/dv a check lists its findings', await page.locator('[data-testid="assist-findings"] li').count() === 1);
    await page.locator('[data-testid="assist-dismiss"]').click();
    await page.locator('[data-testid="assist-translate"]').click();
    await page.locator('[data-testid="assist-translation"]').waitFor({ timeout: 30000 }).catch(() => {});
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /reading-copy$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="assist-reading-docx"]').click()]);
    await settle(page);
    await page.goto(`${subjectUrl}?tab=documents`, { waitUntil: 'networkidle' });
    check('/dv the accepted translation becomes the English reading copy, listed on Documents', await page.locator('tr[data-testid^="document-"][data-type="D5"]').count() === 1);

    // The course.
    await page.goto(`${courseUrl}?tab=assistant`, { waitUntil: 'networkidle' });
    await page.locator('[data-testid="assist-consistency"]').click();
    await page.locator('[data-testid="assist-findings"]').waitFor({ timeout: 30000 }).catch(() => {});
    check('/dv the course\'s consistency check lists its findings, nothing sideways', await page.locator('[data-testid="assist-findings"] li').count() === 1 && await sideways(page) <= 1);

    await page.goto(`${subjectUrl.replace('/dv/', '/en/')}?tab=assistant`, { waitUntil: 'networkidle' });
    check('/en the Assistant tab reads left to right, in English, nothing sideways',
        await page.evaluate(() => document.documentElement.dir) === 'ltr' && (await page.locator('[data-testid="subject-assist"]').innerText()).includes('Improve') && await sideways(page) <= 1);
} catch (e) {
    problems.push(String(e).slice(0, 300));
} finally {
    try {
        if (page) await switches(page, false);
    } catch (e) {
        problems.push(`switches off: ${String(e).slice(0, 200)}`);
    }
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
