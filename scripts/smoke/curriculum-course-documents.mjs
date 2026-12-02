/**
 * Can a finished course be made into its course document, its approval forms and one zip? On a phone, in Dhivehi.
 * (Akuru Curriculum S5, CURRICULUM_BUILD_SPEC §6, §7, §12, STATUS §5vo.)
 *
 * At 390 × 844 under /dv the system admin opens a workspace for the walk and
 * creates a graduate certificate on screen, then fills four subjects
 * completely through the forms' own endpoints (60 credits, the
 * qualification's minimum), so every check passes. On the course's
 * *Course document* tab they type the academic rationale and answer a
 * yes/no line, and it is saved. The course's Documents tab makes the
 * course document as Word (a zip file) and as PDF, and the zip of every
 * document (holding the course document and each subject's outline and
 * approval form). A subject's Documents tab makes its approval form.
 * Every page reads right to left, starts on the first screen, controls are
 * thumb-sized, nothing scrolls sideways; /en reads left to right. Last, the
 * office suspends the walk's workspace. With SMOKE_SHOTS set, the files
 * are saved beside the screenshots.
 *
 *   node scripts/smoke/curriculum-course-documents.mjs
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
    const name = `Walk Course Docs ${Date.now()}`;
    await page.fill('[data-testid="workspace-name"]', name);
    await page.fill('[data-testid="workspace-owner"]', STAFF);
    await page.locator('[data-testid="workspace-create"]').click();
    await saved(page);
    row = page.locator('[data-testid^="workspace-walk-course-docs-"]', { hasText: name });

    await page.goto(`${BASE}/dv/curriculum/courses`, { waitUntil: 'networkidle' });
    await page.fill('[data-testid="course-title"]', 'ތަޙުޤީޤީ ދިރާސާގެ ގްރެޖުއޭޓް ސެޓްފިކެޓް');
    await page.fill('[data-testid="course-short"]', 'GCR');
    await page.fill('[data-testid="course-faculty"]', 'Faculty of Synthetic Studies');
    await page.selectOption('[data-testid="course-qualification"]', 'graduate_certificate');
    await page.locator('[data-testid="course-create"]').click();
    await page.waitForURL(/\/curriculum\/courses\/\d+$/, { timeout: 15000 });
    await settle(page);
    const courseUrl = page.url();
    const courseId = courseUrl.match(/courses\/(\d+)/)[1];
    const C = `${BASE}/dv/curriculum/courses/${courseId}`;
    await post(page, C, { title: 'ތަޙުޤީޤީ ދިރާސާގެ ގްރެޖުއޭޓް ސެޓްފިކެޓް', short_name: 'GCR', faculty: 'Faculty of Synthetic Studies', qualification_type: 'graduate_certificate', mnqf_level: 8,
        study_modes: ['full_time'], delivery_modes: ['face_to_face'], entry_general: 'A Level 7 qualification.', entry_alternative: 'Five years of relevant work.' });
    await post(page, `${C}/clauses`, { pass_rule: 'Complete all assessment components\nObtain a minimum of 50% in all unaided assessments\nObtain at least 50% from the overall aggregate marks of the subject.', late: 'ހުށަހަޅަންޖެހޭ ތާރީޚުން ފަހުން ކޮންމެ ދުވަހަކަށް 5% ކަނޑާނެއެވެ.', honesty: 'Work that is not the student\'s own fails.' });
    await post(page, `${C}/objectives`, { items: [{ text: 'ތަޙުޤީޤީ ގޮތުން ވިސްނުން.' }, { text: 'Apply method to evidence.' }] });
    await page.goto(C, { waitUntil: 'networkidle' });
    const objectiveIds = (await props(page)).objectives.map((o) => o.id);

    let firstSubject = null;
    for (const n of [1, 2, 3, 4]) {
        await post(page, `${C}/subjects`, { name: `ތަޙުޤީޤު ${n}`, code: `GCR70${n}`, credits: 15, semester: n <= 2 ? 1 : 2, kind: 'core' });
        await page.goto(C, { waitUntil: 'networkidle' });
        const subjectId = (await props(page)).subjects.find((s) => s.code === `GCR70${n}`).id;
        firstSubject ??= subjectId;
        const S = `${BASE}/dv/curriculum/subjects/${subjectId}`;
        await post(page, S, { name: `ތަޙުޤީޤު ${n}`, code: `GCR70${n}`, credits: 15, learning_hours: 150, contact_hours: 60, semester: n <= 2 ? 1 : 2, year: 1, kind: 'core',
            synopsis: 'މި މާއްދާއިން ދަރިވަރުންނަށް ތަޙުޤީޤުގެ އުސޫލުތައް ދަސްވެގެން ދާނެއެވެ.', delivery_modes: ['face_to_face'], lecturer_requirement: 'Master\'s degree', objective_ids: objectiveIds,
            vetters: [{ name: 'Expert One', title: 'Professor' }, { name: 'Expert Two', title: 'Lecturer' }] });
        await post(page, `${S}/outcomes`, { items: [
            { text: 'ތަޙުޤީޤުގެ ބާވަތްތައް ބަޔާންކުރުން.', domains: ['knowledge'] }, { text: 'أن يحلل الطالب الأدلة.', domains: ['cognitive'] },
            { text: 'Design a small study.', domains: ['practice'] }, { text: 'Present findings clearly.', domains: ['communication'] },
        ] });
        await page.goto(S, { waitUntil: 'networkidle' });
        const outcomeIds = (await props(page)).outcomes.map((o) => o.id);
        for (let w = 1; w <= 15; w++) {
            await post(page, `${S}/weeks/${w}`, { topic: w === 15 ? 'މުރާޖަޢާ' : `ބައި ${w}`, pedagogy: 'Lecture', credits: 1, learning_hours: 10, contact_hours: 4, f2f_hours: 4, sync_hours: 0, async_hours: 0,
                is_review: w === 15, subtopics: [`ބައި ${w}`], objectives: ['Explain the part.'], readings: [{ text: 'Sample, A. (2025). Methods Today.', pages: `${w}` }], outcome_ids: [outcomeIds[(w - 1) % 4]] });
        }
        await post(page, `${S}/assessments`, { items: [
            { task: 'Proposal', type: 'Written', length: '2000 words', weight: 40, due: 'Week 7', aided: 'aided', details: 'A proposal.', outcome_ids: [outcomeIds[0], outcomeIds[2]] },
            { task: 'Viva', type: 'Oral', length: '30 minutes', weight: 60, due: 'Week 15', aided: 'unaided', details: 'A defence.', outcome_ids: [outcomeIds[1], outcomeIds[3]] },
        ] });
        await post(page, `${S}/texts`, { items: [
            { kind: 'core', author: 'Sample, A.', title: 'Methods Today', year: 2025, publisher: 'Sample Press' },
            { kind: 'core', author: 'ޙަސަން، އ.', title: 'ތަޙުޤީޤު', year: 2026, publisher: 'Sample Press' },
        ] });
    }

    // The course document's own fields.
    await page.goto(`${courseUrl}?tab=document`, { waitUntil: 'networkidle' });
    check('/dv the Course document tab starts on the first screen, right to left, nothing sideways',
        await firstScreen(page.locator('[data-phone-main][data-testid="course-page-document"]')) && await page.evaluate(() => document.documentElement.dir) === 'rtl' && await sideways(page) <= 1);
    await page.fill('[data-testid="cdf-rationale"]', 'ރާއްޖޭގައި ތަޙުޤީޤީ ދިރާސާކުރާ މީހުންގެ ބޭނުން ފުއްދުން.');
    await page.selectOption('[data-testid="cdf-students_transfer"]', '0');
    await page.fill('[data-testid="cdf-demand.year1"]', '20');
    await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /document-fields$/.test(new URL(r.url()).pathname)), page.locator('[data-testid="cdf-save"]').click()]);
    await settle(page);
    await page.reload({ waitUntil: 'networkidle' });
    check('/dv the rationale, a yes/no answer and a number are saved', (await page.locator('[data-testid="cdf-rationale"]').inputValue()).startsWith('ރާއްޖޭ')
        && await page.locator('[data-testid="cdf-students_transfer"]').inputValue() === '0' && await page.locator('[data-testid="cdf-demand.year1"]').inputValue() === '20');
    check('/dv every control on it is thumb-sized', (await small(page)).length === 0, (await small(page)).join(' | '));
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s5-course-document-fields-dv.png`, fullPage: true });

    // The course's documents.
    await page.goto(`${courseUrl}?tab=documents`, { waitUntil: 'networkidle' });
    const checks = (await props(page)).checks;
    check('/dv the finished course passes its checks, and so does every subject', checks?.counts?.error === 0 && checks.subjects.length === 4 && checks.subjects.every((s) => s.counts.error === 0),
        JSON.stringify(checks?.findings?.map((f) => f.id)));
    check('/dv the course\'s Documents tab starts on the first screen, nothing sideways', await firstScreen(page.locator('[data-phone-main][data-testid="course-page-documents"]')) && await sideways(page) <= 1);
    const files = {};
    for (const [type, format, magic] of [['D3', 'docx', 'PK'], ['D3', 'pdf', '%PDF'], ['ZIP', 'zip', 'PK']]) {
        await Promise.all([
            page.waitForResponse((r) => r.request().method() === 'POST' && /\/documents$/.test(new URL(r.url()).pathname), { timeout: 90000 }),
            page.locator(`[data-testid="make-${type}-${format}"]`).click(),
        ]);
        await settle(page);
        const made = page.locator(`tr[data-testid^="document-"][data-type="${type}"][data-format="${format}"]`).first();
        await made.waitFor({ timeout: 30000 }).catch(() => {});
        const href = await made.locator('a').getAttribute('href').catch(() => null);
        const body = href ? await (await page.request.get(`${BASE}${href}`)).body() : Buffer.from('');
        files[`${type}.${format}`] = body;
        check(`/dv making the ${type === 'ZIP' ? 'zip of every document' : `course document as ${format === 'pdf' ? 'PDF' : 'Word'}`} lists it, and it downloads as a real ${format}`,
            body.slice(0, magic.length).toString() === magic && body.length > 2000, `${body.length} bytes`);
    }
    check('/dv the zip holds the course document and every subject\'s outline and approval form',
        ['D3-course-document.docx', 'gcr701/D1-subject-outline.docx', 'gcr704/D2-approval-form.docx'].every((n) => files['ZIP.zip'].includes(Buffer.from(n))));
    if (SHOTS) {
        await page.screenshot({ path: `${SHOTS}/s5-course-documents-dv.png`, fullPage: true });
        for (const [k, v] of Object.entries(files)) if (v.length) writeFileSync(`${SHOTS}/s5-${k.replace('.', '-')}.${k.split('.')[1]}`, v);
    }

    // A subject's approval form.
    await page.goto(`${BASE}/dv/curriculum/subjects/${firstSubject}?tab=documents`, { waitUntil: 'networkidle' });
    await Promise.all([
        page.waitForResponse((r) => r.request().method() === 'POST' && /\/documents$/.test(new URL(r.url()).pathname), { timeout: 60000 }),
        page.locator('[data-testid="make-D2-docx"]').click(),
    ]);
    await settle(page);
    const d2 = page.locator('tr[data-testid^="document-"][data-type="D2"]').first();
    await d2.waitFor({ timeout: 30000 }).catch(() => {});
    const d2href = await d2.locator('a').getAttribute('href').catch(() => null);
    const d2body = d2href ? await (await page.request.get(`${BASE}${d2href}`)).body() : Buffer.from('');
    check('/dv a subject\'s approval form is made and downloads as Word', d2body.slice(0, 2).toString() === 'PK');
    if (SHOTS && d2body.length) writeFileSync(`${SHOTS}/s5-D2.docx`, d2body);

    await page.goto(`${courseUrl.replace('/dv/', '/en/')}?tab=documents`, { waitUntil: 'networkidle' });
    check('/en the course\'s Documents tab reads left to right, in English, nothing sideways',
        await page.evaluate(() => document.documentElement.dir) === 'ltr' && (await page.locator('[data-testid="course-documents"]').innerText()).includes('Course document') && await sideways(page) <= 1);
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
