/**
 * Can a finished subject be made into its outline, as Word and as PDF, and downloaded? On a phone, in Dhivehi.
 * (Akuru Curriculum S4, CURRICULUM_BUILD_SPEC §5, §12, STATUS §5vn.)
 *
 * At 390 × 844 under /dv the system admin opens a workspace for the walk,
 * creates a Master's course and a subject on screen, then fills the subject
 * completely (details, four outcomes, fifteen weeks, two tasks, two texts,
 * the course's clauses and objectives) through the same forms' endpoints,
 * so its checks pass. Its Documents tab offers Word and PDF; each is made,
 * listed, and downloads as a real .docx (a zip) and a real PDF. A second,
 * empty subject's Documents tab says its errors stop the documents and
 * offers its Checks. Every page reads right to left, starts on the first
 * screen, every control is thumb-sized, nothing scrolls sideways; /en reads
 * left to right. Last, the office suspends the walk's workspace. With
 * SMOKE_SHOTS set, the two files are saved beside the screenshots.
 *
 *   node scripts/smoke/curriculum-documents.mjs
 *
 * Environment: SMOKE_BASE_URL, SMOKE_STAFF, SMOKE_PASSWORD, SMOKE_CHROMIUM, SMOKE_SHOTS.
 */
import { writeFileSync } from 'node:fs';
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
    const page = await (await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, acceptDownloads: true })).newPage();
    page.on('pageerror', (e) => problems.push(`page error: ${String(e).slice(0, 140)}`));
    page.on('response', (r) => { if (r.status() >= 500) problems.push(`HTTP ${r.status()} ${r.url()}`); });
    page.on('dialog', (d) => d.accept());
    await page.goto(`${BASE}/dv/login`, { waitUntil: 'networkidle' });
    await page.fill('input[name="identifier"]', STAFF);
    await page.fill('input[name="password"]', PASSWORD);
    await page.locator('form[action$="/login"] button[type="submit"]').first().click();
    await page.waitForURL((u) => !String(u).includes('/login'), { timeout: 20000 });

    await page.goto(`${BASE}/dv/admin/curriculum`, { waitUntil: 'networkidle' });
    const name = `Walk Documents ${Date.now()}`;
    await page.fill('[data-testid="workspace-name"]', name);
    await page.fill('[data-testid="workspace-owner"]', STAFF);
    await page.locator('[data-testid="workspace-create"]').click();
    await saved(page);
    row = page.locator('[data-testid^="workspace-walk-documents-"]', { hasText: name });

    // A course and a subject, on screen.
    await page.goto(`${BASE}/dv/curriculum/courses`, { waitUntil: 'networkidle' });
    await page.fill('[data-testid="course-title"]', 'ތަޙުޤީޤީ ދިރާސާގެ މާސްޓަރސް');
    await page.fill('[data-testid="course-short"]', 'MRS');
    await page.fill('[data-testid="course-faculty"]', 'Faculty of Synthetic Studies');
    await page.selectOption('[data-testid="course-qualification"]', 'masters');
    await page.locator('[data-testid="course-create"]').click();
    await page.waitForURL(/\/curriculum\/courses\/\d+$/, { timeout: 15000 });
    await settle(page);
    const courseId = page.url().match(/courses\/(\d+)/)[1];
    await page.fill('[data-testid="subject-name"]', 'ތަޙުޤީޤުގެ އުސޫލު');
    await page.fill('[data-testid="subject-code"]', 'MRS701');
    await page.fill('[data-testid="subject-credits"]', '15');
    await page.locator('[data-testid="subject-create"]').click();
    await page.waitForURL(/\/curriculum\/subjects\/\d+$/, { timeout: 15000 });
    await settle(page);
    const subjectId = page.url().match(/subjects\/(\d+)/)[1];

    // The rest of the record, through the same endpoints the forms post to.
    const C = `${BASE}/dv/curriculum/courses/${courseId}`;
    const S = `${BASE}/dv/curriculum/subjects/${subjectId}`;
    await post(page, `${C}/clauses`, { pass_rule: 'Complete all assessment components\nObtain a minimum of 50% in all unaided assessments\nObtain at least 50% from the overall aggregate marks of the subject.', late: 'ހުށަހަޅަންޖެހޭ ތާރީޚުން ފަހުން ހުށަހަޅާ ކޮންމެ ދުވަހަކަށް 5% ކަނޑާނެއެވެ.', honesty: 'Work that is not the student\'s own fails.' });
    await post(page, `${C}/objectives`, { items: [{ text: 'ތަޙުޤީޤީ ގޮތުން ވިސްނުން.' }, { text: 'Apply method to evidence.' }] });
    await page.goto(S, { waitUntil: 'networkidle' });
    const objectiveIds = (await props(page)).objectives.map((o) => o.id);
    await post(page, S, { name: 'ތަޙުޤީޤުގެ އުސޫލު', name_alt: 'أصول البحث', code: 'MRS701', credits: 15, learning_hours: 150, contact_hours: 60, semester: 1, year: 1, kind: 'core',
        synopsis: 'މި މާއްދާއިން ދަރިވަރުންނަށް ތަޙުޤީޤުގެ އުސޫލުތައް ދަސްވެގެން ދާނެއެވެ. The subject runs over fifteen weeks.', delivery_modes: ['face_to_face', 'blended'],
        lecturer_requirement: 'ޝަރީޢާގެ ދާއިރާއިން މާސްޓަރސް ޑިގްރީ', objective_ids: objectiveIds, updated_on: '2026-12-03',
        vetters: [{ name: 'Expert One', title: 'Professor' }, { name: 'Expert Two', title: 'Lecturer' }] });
    await post(page, `${S}/outcomes`, { items: [
        { text: 'ތަޙުޤީޤުގެ ބާވަތްތައް ބަޔާންކުރުން.', domains: ['knowledge'] },
        { text: 'أن يحلل الطالب الأدلة.', domains: ['cognitive'] },
        { text: 'Design a small study.', domains: ['practice'] },
        { text: 'Present findings clearly.', domains: ['communication'] },
    ] });
    await page.goto(S, { waitUntil: 'networkidle' });
    const outcomeIds = (await props(page)).outcomes.map((o) => o.id);
    for (let n = 1; n <= 15; n++) {
        await post(page, `${S}/weeks/${n}`, { topic: n === 15 ? 'މުރާޖަޢާ — Review' : `ތަޙުޤީޤު ${n}: ބައި ${n}`, pedagogy: 'Lecture (2hrs) / Tutorial (1hr)', credits: 1, learning_hours: 10, contact_hours: 4,
            f2f_hours: 3, sync_hours: 1, async_hours: 0, is_review: n === 15, block_label: n % 4 === 1 ? `Block ${Math.ceil(n / 4)} (4 Hours)` : '', block_hours: 0,
            subtopics: [`ބައި ${n}`, 'Key terms'], objectives: ['މައުޟޫޢު ބަޔާންކުރުން', 'أن يذكر الطالب الدليل'], readings: [{ text: 'Sample, A. (2025). Methods Today.', pages: `${n * 10}-${n * 10 + 9}` }],
            outcome_ids: [outcomeIds[(n - 1) % 4]] });
    }
    await post(page, `${S}/assessments`, { items: [
        { task: 'ލިޔެގެން ކުރާ ޕްރޮޕޯސަލް', type: 'Written', length: '2000 words', weight: 40, due: 'Week 7', aided: 'aided', details: 'A study proposal.', outcome_ids: [outcomeIds[0], outcomeIds[2]] },
        { task: 'Viva', type: 'Oral', length: '30 minutes', weight: 60, due: 'Week 15', aided: 'unaided', details: 'Defend the study.', outcome_ids: [outcomeIds[1], outcomeIds[3]] },
    ] });
    await post(page, `${S}/texts`, { items: [
        { kind: 'core', author: 'Sample, A.', title: 'Methods Today', year: 2025, publisher: 'Sample Press' },
        { kind: 'core', author: 'ޙަސަން، އ.', title: 'ތަޙުޤީޤު', year: 2026, publisher: 'Sample Press' },
        { kind: 'supplementary', author: 'ابن سينا', title: 'منهج البحث', year: 2024 },
    ] });

    // Its documents.
    await page.goto(`${S}?tab=documents`, { waitUntil: 'networkidle' });
    const checks = (await props(page)).checks;
    check('/dv the filled subject passes its checks', checks?.counts?.error === 0, JSON.stringify(checks?.findings?.map((f) => f.id)));
    check('/dv the Documents tab starts on the first screen, right to left, nothing sideways',
        await firstScreen(page.locator('[data-phone-main][data-testid="subject-page-documents"]')) && await page.evaluate(() => document.documentElement.dir) === 'rtl' && await sideways(page) <= 1);
    const files = {};
    for (const [format, magic] of [['docx', 'PK'], ['pdf', '%PDF']]) {
        await Promise.all([
            page.waitForResponse((r) => r.request().method() === 'POST' && /\/documents$/.test(new URL(r.url()).pathname), { timeout: 60000 }),
            page.locator(`[data-testid="make-D1-${format}"]`).click(),
        ]);
        await settle(page);
        const made = page.locator(`tr[data-testid^="document-"][data-format="${format}"]`).first();
        await made.waitFor({ timeout: 30000 }).catch(() => {});
        const href = await made.locator('a').getAttribute('href').catch(() => null);
        const response = href ? await page.request.get(`${BASE}${href}`) : null;
        const body = response ? await response.body() : Buffer.from('');
        files[format] = body;
        check(`/dv making the ${format === 'pdf' ? 'PDF' : 'Word file'} lists it, and it downloads as a real ${format}`, body.slice(0, magic.length).toString() === magic && body.length > 2000, `${body.length} bytes`);
    }
    check('/dv every control is thumb-sized', (await small(page)).length === 0, (await small(page)).join(' | '));
    if (SHOTS) {
        await page.screenshot({ path: `${SHOTS}/s4-documents-dv.png`, fullPage: true });
        if (files.docx?.length) writeFileSync(`${SHOTS}/s4-subject-outline.docx`, files.docx);
        if (files.pdf?.length) writeFileSync(`${SHOTS}/s4-subject-outline.pdf`, files.pdf);
    }

    // D4: with the MQA layout on (Limits), the same subject is offered its module outline in MQA's layout.
    check('/dv with the MQA layout off, no module outline is offered', await page.locator('[data-testid="kind-D4"]').count() === 0);
    await page.goto(`${BASE}/dv/curriculum/limits`, { waitUntil: 'networkidle' });
    await page.locator('[data-testid="limit-mqa"]').check();
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /\/limits$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="limits-save"]').click()]);
    await settle(page);
    await page.goto(`${S}?tab=documents`, { waitUntil: 'networkidle' });
    const offered = (await props(page)).checks?.counts?.error === 0 ? await page.locator('[data-testid="kind-D4"]').count() : -1;
    if (offered === 1) {
        await Promise.all([
            page.waitForResponse((r) => r.request().method() === 'POST' && /\/documents$/.test(new URL(r.url()).pathname), { timeout: 60000 }),
            page.locator('[data-testid="make-D4-docx"]').click(),
        ]);
        await settle(page);
    }
    const d4 = page.locator('tr[data-testid^="document-"][data-type="D4"]').first();
    await d4.waitFor({ timeout: 30000 }).catch(() => {});
    const d4href = await d4.locator('a').getAttribute('href').catch(() => null);
    const d4body = d4href ? await (await page.request.get(`${BASE}${d4href}`)).body() : Buffer.from('');
    check('/dv with it on, the module outline (MQA layout) is offered, made and downloads as a real Word file, nothing sideways',
        offered === 1 && d4body.slice(0, 2).toString() === 'PK' && d4body.length > 2000 && await sideways(page) <= 1, `offered ${offered}, ${d4body.length} bytes`);
    check('/dv every control is still thumb-sized', (await small(page)).length === 0, (await small(page)).join(' | '));
    if (SHOTS) {
        await page.screenshot({ path: `${SHOTS}/d4-documents-dv.png`, fullPage: true });
        if (d4body.length) writeFileSync(`${SHOTS}/d4-module-outline.docx`, d4body);
    }

    // An unfinished subject.
    await page.goto(C, { waitUntil: 'networkidle' });
    await page.fill('[data-testid="subject-name"]', 'ނުނިމޭ މާއްދާ');
    await page.fill('[data-testid="subject-credits"]', '15');
    await page.locator('[data-testid="subject-create"]').click();
    await page.waitForURL(/\/curriculum\/subjects\/\d+$/, { timeout: 15000 });
    await settle(page);
    await page.locator('[data-testid="tab-documents"]').click();
    const blocked = page.locator('[data-testid="documents-blocked"]');
    check('/dv an unfinished subject\'s Documents tab says its errors stop the documents, in Thaana, and offers no button',
        await blocked.count() === 1 && /[ހ-޿]/.test(await blocked.innerText()) && await page.locator(`[data-testid="make-D1-docx"]`).count() === 0);
    await blocked.locator('button').click();
    check('/dv and takes the person to its checks', await page.locator('[data-testid="subject-page-checks"]').count() === 1);

    await page.goto(`${S.replace('/dv/', '/en/')}?tab=documents`, { waitUntil: 'networkidle' });
    check('/en the Documents tab reads left to right, in English, nothing sideways',
        await page.evaluate(() => document.documentElement.dir) === 'ltr' && (await page.locator('[data-testid="subject-documents"]').innerText()).includes('Subject outline') && await sideways(page) <= 1);
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s4-documents-en.png`, fullPage: true });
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
