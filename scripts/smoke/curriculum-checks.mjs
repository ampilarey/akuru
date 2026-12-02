/**
 * Do the checks say what is wrong with a subject, and take the person there? On a phone, in Dhivehi.
 * (Akuru Curriculum S3, CURRICULUM_BUILD_SPEC §9, §12, STATUS §5vm.)
 *
 * At 390 × 844 under /dv the system admin opens the framework data (the
 * version in use, the qualifications' minimums) and a workspace for the
 * walk, naming themselves its owner. They create a Master's course and a
 * subject. The subject's Checks tab counts its errors in its own label,
 * lists them errors first in Thaana, and "Go there" on a week's finding
 * opens the Weeks tab. The workspace's Limits screen shows the owner's
 * numbers; raising the fewest outcomes to five is saved. The course's
 * Checks tab lists the course's own findings and each subject's tally.
 * Every page reads right to left, starts on the first screen, every
 * control is thumb-sized, nothing scrolls sideways; /en reads left to
 * right. Last, the office suspends the walk's workspace.
 *
 *   node scripts/smoke/curriculum-checks.mjs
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

    // The office's framework data.
    await page.goto(`${BASE}/dv/admin/curriculum`, { waitUntil: 'networkidle' });
    await page.locator('[data-testid="open-framework"]').click();
    await page.waitForURL(/\/admin\/curriculum\/framework$/);
    await settle(page);
    check('/dv the framework data starts on the first screen with the version in use, right to left, nothing sideways',
        await firstScreen(page.locator('[data-phone-main][data-testid="framework"]')) && Number(await page.locator('[data-testid="framework-version"]').getAttribute('data-version')) >= 1
            && await page.evaluate(() => document.documentElement.dir) === 'rtl' && await sideways(page) <= 1);
    check('/dv a Master\'s needs at least 120 credits there', await page.locator('[data-testid="qual-min-masters"]').inputValue() === '120');
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s3-framework-dv.png`, fullPage: true });

    // A workspace, a course and a subject.
    await page.goto(`${BASE}/dv/admin/curriculum`, { waitUntil: 'networkidle' });
    const name = `Walk Checks ${Date.now()}`;
    await page.fill('[data-testid="workspace-name"]', name);
    await page.fill('[data-testid="workspace-owner"]', STAFF);
    await page.locator('[data-testid="workspace-create"]').click();
    await saved(page);
    row = page.locator('[data-testid^="workspace-walk-checks-"]', { hasText: name });
    await page.goto(`${BASE}/dv/curriculum/courses`, { waitUntil: 'networkidle' });
    await page.fill('[data-testid="course-title"]', 'ތަޙުޤީޤީ ދިރާސާގެ މާސްޓަރސް');
    await page.selectOption('[data-testid="course-qualification"]', 'masters');
    await page.locator('[data-testid="course-create"]').click();
    await page.waitForURL(/\/curriculum\/courses\/\d+$/, { timeout: 15000 });
    await settle(page);
    const courseUrl = page.url();
    await page.fill('[data-testid="subject-name"]', 'ތަޙުޤީޤުގެ އުސޫލު');
    await page.fill('[data-testid="subject-credits"]', '15');
    await page.locator('[data-testid="subject-create"]').click();
    await page.waitForURL(/\/curriculum\/subjects\/\d+$/, { timeout: 15000 });
    await settle(page);

    // The subject's checks.
    const tab = page.locator('[data-testid="tab-checks"]');
    check('/dv the Checks tab carries the count of errors in its label', /\(\d+\)/.test(await tab.innerText()), await tab.innerText());
    await tab.click();
    await settle(page);
    const list = page.locator('[data-phone-main][data-testid="subject-page-checks"]');
    const first = page.locator('[data-testid^="check-K"]').first();
    check('/dv the checks start on the first screen, errors first, in Thaana, nothing sideways',
        await firstScreen(list) && Number(await page.locator('[data-testid="check-counts"]').getAttribute('data-errors')) > 0
            && await first.getAttribute('data-severity') === 'error' && /[ހ-޿]/.test(await first.innerText()) && await sideways(page) <= 1);
    check('/dv an empty subject is told its weeks have no topic (K12) and its outcomes are too few (K08)',
        await page.locator('[data-testid="check-K12"]').count() > 0 && await page.locator('[data-testid="check-K08"]').count() === 1);
    check('/dv a check that fires every week shows three, then offers the rest', await page.locator('[data-testid="check-K12"]').count() === 3 && await page.locator('[data-testid="check-more-K12"]').count() === 1);
    check('/dv every control is thumb-sized', (await small(page)).length === 0, (await small(page)).join(' | '));
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s3-checks-dv.png`, fullPage: true });
    await page.locator('[data-testid="check-more-K12"]').click();
    check('/dv and shows all fifteen weeks when asked', await page.locator('[data-testid="check-K12"]').count() === 15);
    await page.locator('[data-testid="check-K12"]').first().locator('button').click();
    check('/dv "Go there" on a week\'s finding opens the Weeks tab', await page.locator('[data-testid="subject-page-weeks"]').count() === 1);

    // The limits.
    await page.goto(`${BASE}/dv/curriculum`, { waitUntil: 'networkidle' });
    await page.locator('[data-testid="open-limits"]').click();
    await page.waitForURL(/\/curriculum\/limits$/);
    await settle(page);
    check('/dv the limits start on the first screen, the owner\'s to change, nothing sideways',
        await firstScreen(page.locator('[data-phone-main][data-testid="limits"]')) && await page.locator('[data-testid="limits-save"]').count() === 1 && await sideways(page) <= 1);
    await page.fill('[data-testid="limit-outcomes_min"]', '5');
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/curriculum\/limits$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="limits-save"]').click()]);
    await settle(page);
    await page.reload({ waitUntil: 'networkidle' });
    check('/dv raising the fewest outcomes to five is saved', await page.locator('[data-testid="limit-outcomes_min"]').inputValue() === '5');
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s3-limits-dv.png`, fullPage: true });

    // The course's checks.
    await page.goto(`${courseUrl}?tab=checks`, { waitUntil: 'networkidle' });
    const tally = page.locator('tr[data-testid^="subject-checks-"]');
    check('/dv the course\'s Checks tab lists its own findings and the subject\'s tally, nothing sideways',
        await page.locator('[data-phone-main][data-testid="course-page-checks"]').count() === 1 && await page.locator('[data-testid="check-K23"]').count() === 1
            && await tally.count() === 1 && Number(await tally.getAttribute('data-errors')) > 0 && await sideways(page) <= 1);
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s3-course-checks-dv.png`, fullPage: true });

    await page.goto(`${courseUrl.replace('/dv/', '/en/')}?tab=checks`, { waitUntil: 'networkidle' });
    check('/en the course\'s checks read left to right, in English, nothing sideways',
        await page.evaluate(() => document.documentElement.dir) === 'ltr' && (await page.locator('[data-testid="check-counts"]').first().innerText()).includes('errors') && await sideways(page) <= 1);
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
