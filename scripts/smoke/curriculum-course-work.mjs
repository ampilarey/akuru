/**
 * Can a course be revised, reviewed and handed round for changes? On a phone, in Dhivehi.
 * (Akuru Curriculum S6, CURRICULUM_BUILD_SPEC §10, §12, STATUS §5vp.)
 *
 * At 390 × 844 under /dv the system admin opens a workspace for the walk and
 * creates a course with two subjects on screen. On *Versions and stage* they
 * move the course to the committee on courses, start a revision (version 2
 * becomes current, version 1 frozen) and write the rationale for a subject.
 * On *Reviews* they record the committee's comment in Thaana, answer it and
 * close it; then start a revision round giving one subject to themselves,
 * due yesterday — it shows as overdue, and their workspace home lists it as
 * outstanding until they mark it done. Every page reads right to left,
 * starts on the first screen, controls are thumb-sized, nothing scrolls
 * sideways; /en reads left to right. Last, the office suspends the walk's
 * workspace.
 *
 *   node scripts/smoke/curriculum-course-work.mjs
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
    const name = `Walk Course Work ${Date.now()}`;
    await page.fill('[data-testid="workspace-name"]', name);
    await page.fill('[data-testid="workspace-owner"]', STAFF);
    await page.locator('[data-testid="workspace-create"]').click();
    await saved(page);
    row = page.locator('[data-testid^="workspace-walk-course-work-"]', { hasText: name });

    await page.goto(`${BASE}/dv/curriculum/courses`, { waitUntil: 'networkidle' });
    await page.fill('[data-testid="course-title"]', 'ޝަރީޢާގެ ޑިޕްލޮމާ');
    await page.selectOption('[data-testid="course-qualification"]', 'diploma');
    await page.locator('[data-testid="course-create"]').click();
    await page.waitForURL(/\/curriculum\/courses\/\d+$/, { timeout: 15000 });
    await settle(page);
    const courseUrl = page.url();
    const C = courseUrl;
    for (const [n, code] of [['ފިޤްހު', 'SHA101'], ['ޙަދީޘް', 'SHA102']]) {
        await post(page, `${C}/subjects`, { name: n, code, credits: 15, semester: 1, kind: 'core' });
    }

    // Versions and stage.
    await page.goto(`${courseUrl}?tab=versions`, { waitUntil: 'networkidle' });
    check('/dv Versions and stage starts on the first screen, right to left, nothing sideways',
        await firstScreen(page.locator('[data-phone-main][data-testid="course-page-versions"]')) && await page.evaluate(() => document.documentElement.dir) === 'rtl' && await sideways(page) <= 1);
    await page.selectOption('[data-testid="stage-select"]', 'coc');
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/stage$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="stage-save"]').click()]);
    await settle(page);
    await page.reload({ waitUntil: 'networkidle' });
    check('/dv the course moves to the committee on courses', await page.locator('[data-testid="stage-select"]').inputValue() === 'coc', await page.locator('[data-testid="stage-select"]').inputValue());
    check('/dv a course with one version has no annex yet', await page.locator('[data-testid="version-notes-none"]').count() === 1);
    await page.locator('[data-testid="version-start"] input').first().fill('2027');
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/versions$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="version-start-save"]').click()]);
    await settle(page);
    check('/dv starting a revision makes version 2 current and keeps version 1',
        await page.locator('[data-testid="version-2"]').getAttribute('data-current') === 'yes' && await page.locator('[data-testid="version-1"]').getAttribute('data-current') === 'no');
    const note = page.locator('[data-testid^="version-note-"]').first();
    await note.fill('ކޮމިޓީގެ ލަފާގެ މަތިން ކްރެޑިޓް ބަދަލުކުރެވުނު.');
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /versions\/notes$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="version-notes-save"]').click()]);
    await settle(page);
    await page.reload({ waitUntil: 'networkidle' });
    check('/dv the rationale for a change is saved for Annex 1', (await page.locator('[data-testid^="version-note-"]').first().inputValue()).startsWith('ކޮމިޓީ'));
    check('/dv every control is thumb-sized', (await small(page)).length === 0, (await small(page)).join(' | '));
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s6-versions-dv.png`, fullPage: true });

    // Reviews.
    await page.goto(`${courseUrl}?tab=reviews`, { waitUntil: 'networkidle' });
    check('/dv Reviews starts on the first screen, nothing sideways', await firstScreen(page.locator('[data-phone-main][data-testid="course-page-reviews"]')) && await sideways(page) <= 1);
    await page.selectOption('[data-testid="review-body"]', 'coc');
    await page.fill('[data-testid="review-comment"]', 'ނަތީޖާތައް ބްލޫމްގެ ފިޔަވަޅުތަކާ ގުޅުވާ.');
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/reviews$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="review-add"]').click()]);
    await settle(page);
    const review = page.locator('li[data-testid^="review-"]').first();
    check('/dv the committee\'s comment is recorded, open, in Thaana', await review.getAttribute('data-status') === 'open' && /[ހ-޿]/.test(await review.innerText()));
    await review.locator('textarea').fill('Outcomes now start with measurable verbs.');
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/reply$/.test(new URL(r.url()).pathname)), review.locator('[data-testid^="review-reply-save-"]').click()]);
    await settle(page);
    await page.locator('li[data-testid^="review-"][data-status="answered"]').waitFor({ timeout: 10000 }).catch(() => {});
    check('/dv answering it marks it answered, without a reload', await page.locator('li[data-testid^="review-"]').first().getAttribute('data-status') === 'answered', String(await page.locator('li[data-testid^="review-"]').first().getAttribute('data-status')) + ' ' + JSON.stringify((await props(page)).errors));
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/status$/.test(new URL(r.url()).pathname)), page.locator('li[data-testid^="review-"]').first().locator('[data-testid^="review-toggle-"]').click()]);
    await settle(page);
    await page.locator('li[data-testid^="review-"][data-status="closed"]').waitFor({ timeout: 10000 }).catch(() => {});
    check('/dv and closing it closes it', await page.locator('li[data-testid^="review-"]').first().getAttribute('data-status') === 'closed', String(await page.locator('li[data-testid^="review-"]').first().getAttribute('data-status')));

    // A revision round.
    const me = (await props(page)).work.members[0].user_id;
    const subjects = (await props(page)).subjects;
    await page.fill('[data-testid="round-title"]', 'ކޮމިޓީއަށްފަހު');
    const yesterday = new Date(Date.now() - 86400000).toISOString().slice(0, 10);
    await page.fill('[data-testid="round-due"]', yesterday);
    await page.selectOption(`[data-testid="round-assign-${subjects[0].id}"]`, String(me));
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/rounds$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="round-create"]').click()]);
    await settle(page);
    const item = page.locator('tr[data-testid^="round-item-"]').first();
    check('/dv a round gives the subject to a member, overdue since its date has passed', await item.getAttribute('data-done') === 'no' && (await item.innerText()).includes(await page.evaluate(() => window.history.state.page.props.t.round_overdue)));
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s6-reviews-dv.png`, fullPage: true });

    await page.goto(`${BASE}/dv/curriculum`, { waitUntil: 'networkidle' });
    check('/dv their home lists it as outstanding', await page.locator(`[data-testid="outstanding-${subjects[0].id}"]`).count() === 1);
    await page.goto(`${courseUrl}?tab=reviews`, { waitUntil: 'networkidle' });
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/done$/.test(new URL(r.url()).pathname)), page.locator('[data-testid^="round-done-"]').first().click()]);
    await settle(page);
    await page.goto(`${BASE}/dv/curriculum`, { waitUntil: 'networkidle' });
    check('/dv marking it done takes it off their home', await page.locator('[data-testid="curriculum-outstanding"]').count() === 0);

    await page.goto(`${courseUrl.replace('/dv/', '/en/')}?tab=reviews`, { waitUntil: 'networkidle' });
    check('/en Reviews reads left to right, in English, nothing sideways',
        await page.evaluate(() => document.documentElement.dir) === 'ltr' && (await page.locator('[data-testid="course-reviews"]').innerText()).includes('Revision rounds') && await sideways(page) <= 1);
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
