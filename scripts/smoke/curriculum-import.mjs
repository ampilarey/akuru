/**
 * Can an old outline's proposed values be checked, corrected and saved as a subject, and only what was ticked? On a phone, in Dhivehi.
 * (Akuru Curriculum S8, CURRICULUM_BUILD_SPEC §12, STATUS §5vr.)
 *
 * At 390 × 844 under /dv the system admin opens a workspace for the walk
 * and creates a course: with the assistant switched off, the course has no
 * Import tab. A fixture then plants one import with a synthetic proposal
 * (scripts/smoke/fixtures/curriculum-import.php, local sites only), as if
 * the assistant had read an old outline. The course now shows *Import*,
 * listing it as ready to review. The review page shows each value beside
 * the passage it came from; the person ticks the name, code and credits,
 * corrects the name, ticks every outcome, and saves — the new subject holds
 * exactly that, and its synopsis (proposed, not ticked) stays empty. Every
 * page reads right to left, starts on the first screen, controls are
 * thumb-sized, nothing scrolls sideways; /en reads left to right. Last, the
 * office suspends the walk's workspace.
 *
 *   node scripts/smoke/curriculum-import.mjs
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

    await page.goto(`${BASE}/dv/admin/curriculum`, { waitUntil: 'networkidle' });
    const name = `Walk Import ${Date.now()}`;
    await page.fill('[data-testid="workspace-name"]', name);
    await page.fill('[data-testid="workspace-owner"]', STAFF);
    await page.locator('[data-testid="workspace-create"]').click();
    await saved(page);
    row = page.locator('[data-testid^="workspace-walk-import-"]', { hasText: name });
    await page.goto(`${BASE}/dv/curriculum/courses`, { waitUntil: 'networkidle' });
    await page.fill('[data-testid="course-title"]', 'ޝަރީޢާގެ މާސްޓަރސް');
    await page.locator('[data-testid="course-create"]').click();
    await page.waitForURL(/\/curriculum\/courses\/\d+$/, { timeout: 15000 });
    await settle(page);
    const courseUrl = page.url();
    const courseId = courseUrl.match(/courses\/(\d+)/)[1];
    check('/dv with the assistant off, the course has no Import tab', await page.locator('[data-testid="tab-import"]').count() === 0);

    // As if the assistant had read an old outline.
    const importId = execFileSync('php', ['scripts/smoke/fixtures/curriculum-import.php', courseId]).toString().trim();
    await page.goto(`${courseUrl}?tab=import`, { waitUntil: 'networkidle' });
    check('/dv once something was imported the tab shows, listing it ready to review, right to left, nothing sideways',
        await page.locator(`[data-testid="import-${importId}"]`).getAttribute('data-status') === 'proposed' && await page.evaluate(() => document.documentElement.dir) === 'rtl' && await sideways(page) <= 1);
    check('/dv with the assistant off there is no upload', await page.locator('[data-testid="import-upload"]').count() === 0);
    await page.locator(`[data-testid="import-open-${importId}"]`).click();
    await page.waitForURL(/\/curriculum\/imports\/\d+$/);
    await settle(page);
    check('/dv the review starts on the first screen, each value beside its passage, nothing sideways',
        await firstScreen(page.locator('[data-phone-main][data-testid="import-review"]')) && (await page.locator('[data-testid="import-part-subject"]').innerText()).includes('SUBJECT CODE | OLD701') && await sideways(page) <= 1);
    check('/dv nothing starts ticked', (await page.locator('input[type="checkbox"]').evaluateAll((els) => els.filter((e) => e.checked).length)) === 0);
    await page.locator('[data-testid="import-keep-subject-name"]').check();
    await page.fill('[data-testid="import-subject-name"]', 'ތަޙުޤީޤުގެ އުސޫލު (ރަނގަޅުކުރެވިފައި)');
    await page.locator('[data-testid="import-keep-subject-code"]').check();
    await page.locator('[data-testid="import-keep-subject-credits"]').check();
    await page.locator('[data-testid="import-tick-outcomes"]').click();
    check('/dv every control is thumb-sized', (await small(page)).length === 0, (await small(page)).join(' | '));
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s8-import-review-dv.png`, fullPage: true });
    await page.locator('[data-testid="import-save"]').click();
    await page.waitForURL(/\/curriculum\/subjects\/\d+$/, { timeout: 15000 });
    await settle(page);
    const subject = (await props(page)).subject;
    const outcomes = (await props(page)).outcomes;
    check('/dv saving makes the subject from the ticked values, corrected', subject.name === 'ތަޙުޤީޤުގެ އުސޫލު (ރަނގަޅުކުރެވިފައި)' && subject.code === 'OLD701' && subject.credits === 15 && outcomes.length === 2, JSON.stringify([subject.name, subject.code, subject.credits, outcomes.length]));
    check('/dv and leaves out what was not ticked', !subject.synopsis);

    await page.goto(`${courseUrl.replace('/dv/', '/en/')}?tab=import`, { waitUntil: 'networkidle' });
    check('/en the Import tab reads left to right, in English, with the import saved, nothing sideways',
        await page.evaluate(() => document.documentElement.dir) === 'ltr' && (await page.locator(`[data-testid="import-${importId}"]`).innerText()).includes('Saved as a subject') && await sideways(page) <= 1);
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
