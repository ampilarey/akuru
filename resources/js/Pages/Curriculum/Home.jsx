import { Link, router } from '@inertiajs/react';
import AppShell from '../../Layouts/AppShell';

/**
 * Akuru Curriculum S1 (CURRICULUM_BUILD_SPEC §12): a workspace's home — what
 * it is, the person's role, its members, and the other workspaces they may
 * switch to. Courses arrive in S2.
 */
export default function Home({ workspace, workspaces = [], courses = [], outstanding = [], t = {} }) {
    const others = workspaces.filter((w) => w.id !== workspace.id);

    return (
        <AppShell title={workspace.name}>
            <p className="mb-4 text-sm text-gray-600">{t.home_intro}</p>
            <section className="mb-6 grid gap-3 sm:grid-cols-2" data-phone-main data-testid="curriculum-home">
                <div className="rounded-lg border bg-white p-4" data-testid="curriculum-role" data-role={workspace.role}>
                    <h2 className="text-sm font-semibold text-gray-600">{t.your_role}</h2>
                    <p className="mt-1 text-lg font-semibold">{t[`role_${workspace.role}`]}</p>
                    <p className="mt-1 text-sm text-gray-600">{t[`role_${workspace.role}_about`]}</p>
                </div>
                <div className="rounded-lg border bg-white p-4">
                    <h2 className="text-sm font-semibold text-gray-600">{t.members_count}</h2>
                    <p className="mt-1 text-lg font-semibold" data-testid="curriculum-member-count">{workspace.members}</p>
                    <Link href="/curriculum/members" className="btn-secondary mt-2 inline-flex min-h-[2.75rem] items-center" data-testid="open-members">{t.open_members}</Link>
                    <Link href="/curriculum/limits" className="btn-secondary mt-2 ms-2 inline-flex min-h-[2.75rem] items-center" data-testid="open-limits">{t.open_limits}</Link>
                    <Link href="/curriculum/usage" className="btn-secondary mt-2 ms-2 inline-flex min-h-[2.75rem] items-center" data-testid="open-usage">{t.usage_title}</Link>
                </div>
            </section>
            {outstanding.length > 0 && (
                <section className="mb-6 rounded-lg border border-amber-300 bg-amber-50 p-4" data-testid="curriculum-outstanding">
                    <h2 className="mb-2 text-lg font-semibold">{t.outstanding_title}</h2>
                    <ul className="divide-y">
                        {outstanding.map((o) => (
                            <li key={`${o.course_id}-${o.subject_id}-${o.round}`}>
                                <Link href={`/curriculum/subjects/${o.subject_id}`} className="flex min-h-[2.75rem] flex-col justify-center py-1" data-testid={`outstanding-${o.subject_id}`}>
                                    <span className="font-medium text-blue-700 underline" dir="auto">{o.subject}</span>
                                    <span className="text-sm text-gray-600" dir="auto">{o.round}{o.due_on ? ' · ' : ''}{o.due_on && <bdi dir="ltr" className={o.overdue ? 'text-red-700' : ''}>{o.due_on}</bdi>}{o.overdue ? ` · ${t.round_overdue}` : ''}</span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
            <section className="mb-6 rounded-lg border bg-white p-4" data-testid="curriculum-courses">
                <h2 className="text-lg font-semibold">{t.courses_heading}</h2>
                {courses.length === 0 ? <p className="mt-1 text-sm text-gray-600">{t.courses_none}</p> : (
                    <ul className="mt-2 divide-y">
                        {courses.map((c) => (
                            <li key={c.id}>
                                <Link href={`/curriculum/courses/${c.id}`} className="flex min-h-[2.75rem] items-center justify-between gap-2 py-1" data-testid={`home-course-${c.id}`}>
                                    <span className="font-medium text-blue-700 underline" dir="auto">{c.title}</span>
                                    <span className="text-sm text-gray-500">{t[`stage_${c.stage}`]}</span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
                <Link href="/curriculum/courses" className="btn-secondary mt-3 inline-flex min-h-[2.75rem] items-center" data-testid="open-courses">{t.all_courses}</Link>
            </section>
            {others.length > 0 && (
                <section className="rounded-lg border bg-white p-4" data-testid="curriculum-switch">
                    <h2 className="mb-2 text-lg font-semibold">{t.switch_heading}</h2>
                    <ul className="divide-y">
                        {others.map((w) => (
                            <li key={w.id} className="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span dir="auto">{w.name} <span className="text-sm text-gray-500">· {t[`role_${w.role}`]}</span></span>
                                <button type="button" className="btn-secondary min-h-[2.75rem]" onClick={() => router.post(`/curriculum/workspace/${w.id}`)} data-testid={`switch-${w.id}`}>{t.switch_to}</button>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </AppShell>
    );
}
