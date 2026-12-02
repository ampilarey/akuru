/**
 * Can a curriculum workspace's owner write a course, a subject and its weeks? On a phone, in Dhivehi.
 * (Akuru Curriculum S2, CURRICULUM_BUILD_SPEC §12, STATUS §5vl.)
 *
 * At 390 × 844 under /dv the system admin opens a workspace for the walk in
 * the admin panel, naming themselves its owner. In the workspace they create
 * a degree course with a Thaana title, add a three-credit subject, write two
 * outcomes, and fill week 1 with a topic, its hours, a subtopic and the
 * outcomes it covers. The week totals then show what the weeks add up to
 * against what the subject states. Every page reads right to left, starts
 * on the first screen, every control is thumb-sized, and nothing scrolls
 * sideways. Under /en the subject reads left to right. Last, the office
 * suspends the walk's workspace (other walks expect one workspace).
 *
 *   node scripts/smoke/curriculum-courses.mjs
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

    // A workspace for the walk.
    await page.goto(`${BASE}/dv/admin/curriculum`, { waitUntil: 'networkidle' });
    const name = `Walk Courses ${Date.now()}`;
    await page.fill('[data-testid="workspace-name"]', name);
    await page.fill('[data-testid="workspace-owner"]', STAFF);
    await page.locator('[data-testid="workspace-create"]').click();
    await saved(page);
    row = page.locator('[data-testid^="workspace-walk-courses-"]', { hasText: name });
    check('/dv the office opens a workspace for the walk', await row.count() === 1);

    // A course.
    await page.goto(`${BASE}/dv/curriculum/courses`, { waitUntil: 'networkidle' });
    check('/dv Courses starts on the first screen, right to left, nothing sideways',
        await firstScreen(page.locator('[data-phone-main][data-testid="courses"]')) && await page.evaluate(() => document.documentElement.dir) === 'rtl' && await sideways(page) <= 1);
    const title = 'ޝަރީޢާ އަދި ޤާނޫނުގެ ބެޗްލަރ ޑިގްރީ';
    await page.fill('[data-testid="course-title"]', title);
    await page.selectOption('[data-testid="course-qualification"]', 'bachelor');
    await page.locator('[data-testid="course-create"]').click();
    await page.waitForURL(/\/curriculum\/courses\/\d+$/, { timeout: 15000 });
    await settle(page);
    check('/dv creating a course opens it on its subjects, right to left, nothing sideways',
        await firstScreen(page.locator('[data-phone-main][data-testid="course-page-subjects"]')) && (await page.locator('h1').first().innerText()).includes('ޝަރީޢާ') && await sideways(page) <= 1);
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s2-course-dv.png`, fullPage: true });

    // A subject.
    await page.fill('[data-testid="subject-name"]', 'އިސްލާމީ ފިޤްހުގެ އުސޫލު');
    await page.fill('[data-testid="subject-credits"]', '3');
    await page.fill('[data-testid="subject-semester"]', '1');
    await page.locator('[data-testid="subject-create"]').click();
    await page.waitForURL(/\/curriculum\/subjects\/\d+$/, { timeout: 15000 });
    await settle(page);
    const weeks = page.locator('[data-testid^="week-open-"]');
    check('/dv adding a subject opens its weeks: fifteen of them, first screen, nothing sideways',
        await firstScreen(page.locator('[data-phone-main][data-testid="subject-page-weeks"]')) && await weeks.count() === 15 && await sideways(page) <= 1, String(await weeks.count()));
    check('/dv with no week filled, the totals show the weeks fall short of the subject', await page.locator('[data-testid="total-credits"]').getAttribute('data-off') === 'yes');

    // Outcomes.
    await page.locator('[data-testid="tab-outcomes"]').click();
    await settle(page);
    await page.locator('[data-testid="outcome-add"]').click();
    await page.fill('[data-testid="outcome-text-0"]', 'ފިޤްހުގެ އުސޫލުތައް ބަޔާންކުރުން.');
    await page.locator('[data-testid="outcome-domains-0-knowledge"]').check();
    await page.locator('[data-testid="outcome-add"]').click();
    await page.fill('[data-testid="outcome-text-1"]', 'Apply the rules of inference to a new case.');
    await page.locator('[data-testid="outcome-domains-1-cognitive"]').check();
    await page.locator('[data-testid="outcomes-save"]').click();
    await saved(page);
    check('/dv two outcomes, one in Thaana and one in English, are saved in order',
        await page.locator('[data-testid="outcome-text-0"]').inputValue() === 'ފިޤްހުގެ އުސޫލުތައް ބަޔާންކުރުން.' && await page.locator('[data-testid="outcome-text-1"]').inputValue() === 'Apply the rules of inference to a new case.');
    check('/dv the English outcome reads left to right inside the Dhivehi page', await page.locator('[data-testid="outcome-text-1"]').evaluate((e) => getComputedStyle(e).direction) === 'ltr');
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s2-outcomes-dv.png`, fullPage: true });

    // Week 1.
    await page.locator('[data-testid="tab-weeks"]').click();
    await settle(page);
    await page.locator('[data-testid="week-open-1"]').click();
    const form = page.locator('[data-testid="week-form-1"]');
    await form.waitFor();
    await form.locator('[data-testid="week-topic"]').fill('ފިޤްހުގެ އުސޫލަށް ތަޢާރުފު');
    await form.locator('[data-testid="week-credits"]').fill('3');
    await form.locator('[data-testid="week-learning_hours"]').fill('8');
    await form.locator('[data-testid="week-contact_hours"]').fill('3');
    await form.locator('[data-testid="week-subtopic-add"]').click();
    await form.locator('[data-testid="week-subtopic-0"]').fill('އުސޫލުލް ފިޤްހުގެ މާނަ');
    await form.locator('[data-testid^="week-outcomes-"]').first().check();
    // The flash from saving the outcomes is still on screen, so wait for the week's own answer.
    await Promise.all([
        page.waitForResponse((r) => /\/weeks\/1$/.test(new URL(r.url()).pathname) && r.request().method() === 'POST'),
        form.locator('[data-testid="week-save"]').click(),
    ]);
    await settle(page);
    await page.locator('[data-testid="week-1"][data-filled="yes"]').waitFor({ timeout: 10000 }).catch(() => {});
    check('/dv week 1 is saved with its topic', await page.locator('[data-testid="week-1"]').getAttribute('data-filled') === 'yes');
    const credits = page.locator('[data-testid="total-credits"]');
    check('/dv the totals now show the weeks\' credits agree with the subject', await credits.getAttribute('data-off') === 'no' && (await credits.innerText()).includes('3'), await credits.innerText());
    check('/dv every control is thumb-sized', (await small(page)).length === 0, (await small(page)).join(' | '));
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s2-weeks-dv.png`, fullPage: true });

    const subjectUrl = page.url().replace('/dv/', '/en/');
    await page.goto(subjectUrl, { waitUntil: 'networkidle' });
    check('/en the subject reads left to right, in English, nothing sideways',
        await page.evaluate(() => document.documentElement.dir) === 'ltr' && (await page.locator('[data-testid="week-totals"]').innerText()).includes('Weeks add up to') && await sideways(page) <= 1);
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s2-weeks-en.png`, fullPage: true });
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
