/**
 * Can a workspace type Part A once, fill Part B for a programme and make
 * MQA's programme document — on a phone, in Dhivehi?
 * (Akuru Curriculum S11, CURRICULUM_BUILD_SPEC §12, STATUS §5vu.)
 *
 * At 390 × 844 under /dv the system admin opens a workspace for the walk and
 * a course: the course has no MQA tab. On Limits the MQA layout goes on; a
 * link to Part A appears. Part A starts on the first screen in four groups;
 * two sections are typed and saved, and the count says so. The course's MQA
 * tab says eighteen sections are still empty, links to Part A, and saves
 * Part B's medium of instruction. The Documents tab offers the MQA
 * programme document (stopped by the course's checks, like D3). Every page
 * reads right to left, starts on the first screen, controls are
 * thumb-sized, nothing scrolls sideways; /en reads left to right. Last, the
 * walk's workspace is suspended.
 *
 *   node scripts/smoke/curriculum-mqa.mjs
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
    const name = `Walk MQA ${Date.now()}`;
    await page.fill('[data-testid="workspace-name"]', name);
    await page.fill('[data-testid="workspace-owner"]', STAFF);
    await page.locator('[data-testid="workspace-create"]').click();
    await saved(page);
    row = page.locator('[data-testid^="workspace-walk-mqa-"]', { hasText: name });
    await page.goto(`${BASE}/dv/curriculum/courses`, { waitUntil: 'networkidle' });
    await page.fill('[data-testid="course-title"]', 'ޝަރީޢާގެ ޑިޕްލޮމާ');
    await page.locator('[data-testid="course-create"]').click();
    await page.waitForURL(/\/curriculum\/courses\/\d+$/, { timeout: 15000 });
    await settle(page);
    const courseUrl = page.url();
    check('/dv with the MQA layout off, the course has no MQA tab', await page.locator('[data-testid="tab-mqa"]').count() === 0);

    // Limits: the MQA layout on.
    await page.goto(`${BASE}/dv/curriculum/limits`, { waitUntil: 'networkidle' });
    await page.locator('[data-testid="limit-mqa"]').check();
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/limits$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="limits-save"]').click()]);
    await page.locator('[data-testid="open-institution"]').waitFor({ timeout: 15000 }).catch(() => {});
    check('/dv saving the MQA layout on shows the way to Part A', await page.locator('[data-testid="open-institution"]').count() === 1);

    // Part A.
    await page.locator('[data-testid="open-institution"]').click();
    await page.waitForURL(/\/curriculum\/institution$/, { timeout: 15000 });
    await settle(page);
    check('/dv Part A starts on the first screen, in four groups, right to left, nothing sideways',
        await firstScreen(page.locator('[data-phone-main][data-testid="institution"]')) && await page.locator('fieldset[data-testid^="institution-group-"]').count() === 4
        && await page.evaluate(() => document.documentElement.dir) === 'rtl' && await sideways(page) <= 1);
    await page.fill('[data-testid="institution-introduction"]', 'އަކުރު އިންސްޓިޓިއުޓަކީ ޤުރުއާނާއި ޢަރަބި ކިޔަވައިދޭ މުއައްސަސާއެކެވެ.');
    await page.fill('[data-testid="institution-withdrawal"]', 'ފީ އަނބުރާ ދެވެނީ ކިޔެވުން ފެށުމުގެ ކުރިން.');
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/institution$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="institution-save"]').click()]);
    await settle(page);
    check('/dv saving Part A counts the two typed sections', (await page.locator('[data-testid="institution-count"]').innerText()).startsWith('2 /'));
    check('/dv every control is thumb-sized', (await small(page)).length === 0, (await small(page)).join(' | '));
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s11-institution-dv.png`, fullPage: true });

    // Part B on the course.
    await page.goto(`${courseUrl}?tab=mqa`, { waitUntil: 'networkidle' });
    check('/dv the course\'s MQA tab starts on the first screen and says eighteen Part A sections are empty',
        await firstScreen(page.locator('[data-phone-main][data-testid="course-page-mqa"]')) && await page.locator('[data-testid="mqa-part-a"]').getAttribute('data-missing') === '18' && await sideways(page) <= 1);
    await page.fill('[data-testid="mqa-b-medium"]', 'ދިވެހި އަދި ޢަރަބި');
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/mqa$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="mqa-b-save"]').click()]);
    await settle(page);
    await page.goto(`${courseUrl}?tab=mqa`, { waitUntil: 'networkidle' });
    check('/dv Part B\'s medium of instruction is saved', await page.locator('[data-testid="mqa-b-medium"]').inputValue() === 'ދިވެހި އަދި ޢަރަބި');
    check('/dv every control on the MQA tab is thumb-sized', (await small(page)).length === 0, (await small(page)).join(' | '));
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s11-mqa-tab-dv.png`, fullPage: true });
    await page.goto(`${courseUrl}?tab=documents`, { waitUntil: 'networkidle' });
    check('/dv the Documents tab lists the MQA programme document among what it makes, stopped by the checks like D3',
        (await props(page)).mqa !== null && await page.locator('[data-testid="documents-blocked"]').count() === 1);

    await page.goto(`${courseUrl.replace('/dv/', '/en/')}?tab=mqa`, { waitUntil: 'networkidle' });
    check('/en the MQA tab reads left to right, in English, nothing sideways',
        await page.evaluate(() => document.documentElement.dir) === 'ltr' && (await page.locator('[data-testid="course-mqa"]').innerText()).includes('Medium of instruction') && await sideways(page) <= 1);
} catch (e) {
    problems.push(String(e).slice(0, 300));
} finally {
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
