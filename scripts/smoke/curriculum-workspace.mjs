/**
 * Can the office open a curriculum workspace, and its owner run its members? On a phone, in Dhivehi.
 * (Akuru Curriculum S1, CURRICULUM_BUILD_SPEC §12, STATUS §5vk.)
 *
 * At 390 × 844 under /dv the system admin opens Curriculum workspaces in the
 * admin panel, opens a workspace naming themselves its owner, and sees it
 * listed. Curriculum is then in their workspace switcher. Its home shows
 * the owner's role. On Members they add a seeded teacher as a reviewer,
 * make them an editor, and remove them again. Every page reads right to
 * left, starts on the first screen, and nothing scrolls sideways. Under /en
 * the home reads left to right. Last, the office suspends the walk's
 * workspace, which closes it to its owner (and leaves the system admin with
 * one workspace, as other walks expect).
 *
 *   node scripts/smoke/curriculum-workspace.mjs
 *
 * Environment: SMOKE_BASE_URL, SMOKE_STAFF, SMOKE_PASSWORD, SMOKE_CHROMIUM, SMOKE_SHOTS.
 */
import { chromium } from 'playwright';

const BASE = process.env.SMOKE_BASE_URL ?? 'http://127.0.0.1:8000';
const STAFF = process.env.SMOKE_STAFF ?? 'superadmin@akuru.edu.mv';
const PASSWORD = process.env.SMOKE_PASSWORD ?? 'password';
const MEMBER = process.env.SMOKE_CURRICULUM_MEMBER ?? 'teacher@akuru.edu.mv';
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

    // The office.
    await page.goto(`${BASE}/dv/admin/curriculum`, { waitUntil: 'networkidle' });
    const main = page.locator('[data-phone-main][data-testid="workspaces"]');
    check('/dv the office lists workspaces first, right to left, nothing sideways', await main.count() === 1 && (await main.boundingBox()).y < 844 && await page.evaluate(() => document.documentElement.dir) === 'rtl' && await sideways(page) <= 1);
    const name = `Walk Faculty ${Date.now()}`;
    await page.fill('[data-testid="workspace-name"]', name);
    await page.fill('[data-testid="workspace-owner"]', STAFF);
    await page.locator('[data-testid="workspace-create"]').click();
    await page.locator('[data-testid="flash-success"]').waitFor({ timeout: 15000 }).catch(() => {});
    await settle(page);
    const row = page.locator('[data-testid^="workspace-walk-faculty-"]', { hasText: name });
    check('/dv opening a workspace naming its owner lists it, active', await row.count() === 1 && await row.getAttribute('data-status') === 'active', name);
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s1-curriculum-office-dv.png`, fullPage: true });

    // The workspace.
    await page.goto(`${BASE}/dv/curriculum`, { waitUntil: 'networkidle' });
    const home = page.locator('[data-phone-main][data-testid="curriculum-home"]');
    check('/dv its home shows the owner\'s role on the first screen, right to left, nothing sideways',
        await home.count() === 1 && (await home.boundingBox()).y < 844 && await page.locator('[data-testid="curriculum-role"]').getAttribute('data-role') === 'owner'
            && /[ހ-޿]/.test(await page.locator('[data-testid="curriculum-role"]').innerText()) && await sideways(page) <= 1);
    const held = await page.evaluate(() => (window.history.state?.page?.props?.auth?.workspaces ?? []).map((w) => w.key));
    check('/dv Curriculum is among the workspaces they hold', Array.isArray(held) && held.includes('curriculum'), JSON.stringify(held));
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s1-curriculum-home-dv.png`, fullPage: true });

    // Members.
    await page.locator('[data-testid="open-members"]').click();
    await page.waitForURL(/\/curriculum\/members$/);
    await settle(page);
    const members = page.locator('[data-phone-main][data-testid="members"]');
    check('/dv Members lists the owner first, right to left, nothing sideways', await members.count() === 1 && await page.locator('[data-testid^="member-"][data-role="owner"]').count() === 1 && await sideways(page) <= 1);
    const findMember = () => page.locator('tr[data-testid^="member-"]', { hasText: MEMBER });
    if (await findMember().count() > 0) {
        await findMember().locator('[data-testid^="member-remove-"]').click();
        await settle(page);
    }
    await page.fill('[data-testid="member-identifier"]', MEMBER);
    await page.selectOption('[data-testid="member-role"]', 'reviewer');
    await page.locator('[data-testid="member-add"]').click();
    await page.locator('[data-testid="flash-success"]').waitFor({ timeout: 15000 }).catch(() => {});
    await settle(page);
    check('/dv the owner adds a member as a reviewer', await findMember().count() === 1 && await findMember().getAttribute('data-role') === 'reviewer');
    await findMember().locator('select[data-testid^="member-role-"]').selectOption('editor');
    await page.waitForTimeout(400);
    await settle(page);
    check('/dv and makes them an editor', await findMember().getAttribute('data-role') === 'editor');
    if (SHOTS) await page.screenshot({ path: `${SHOTS}/s1-curriculum-members-dv.png`, fullPage: true });
    await findMember().locator('[data-testid^="member-remove-"]').click();
    await page.waitForTimeout(400);
    await settle(page);
    check('/dv and removes them', await findMember().count() === 0);
    const small = await page.locator('main button, main select, main a.btn-secondary').evaluateAll((els) => els.filter((e) => e.offsetParent && e.getBoundingClientRect().height < 40).map((e) => e.innerText || e.getAttribute('aria-label')));
    check('/dv every control is thumb-sized', small.length === 0, small.join(' | '));

    await page.goto(`${BASE}/en/curriculum`, { waitUntil: 'networkidle' });
    check('/en the home reads left to right, in English, nothing sideways', await page.evaluate(() => document.documentElement.dir) === 'ltr' && (await page.locator('[data-testid="curriculum-role"]').innerText()).includes('Owner') && await sideways(page) <= 1);

    // Clean up: the office suspends the walk's workspace, which closes it to its members — so the
    // system admin holds one workspace again, as the admin-hub walk expects.
    await page.goto(`${BASE}/dv/admin/curriculum`, { waitUntil: 'networkidle' });
    await row.locator('[data-testid^="workspace-suspend-"]').click();
    await page.locator('[data-testid="flash-success"]').waitFor({ timeout: 15000 }).catch(() => {});
    await settle(page);
    check('/dv the office suspends it', await row.getAttribute('data-status') === 'suspended');
    const closed = await page.goto(`${BASE}/dv/curriculum`, { waitUntil: 'networkidle' });
    check('/dv and its owner can no longer open it', closed.status() === 403);
} catch (e) {
    problems.push(String(e).slice(0, 300));
} finally {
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
