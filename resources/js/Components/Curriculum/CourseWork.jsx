import { router, useForm } from '@inertiajs/react';
import FormErrors from '../FormErrors';
import { Field } from './OrderedList';
import { fillPhrase } from './CheckList';

/**
 * Akuru Curriculum S6: a course's versions and stage, and its review
 * comments and revision rounds — the two course tabs that track the course
 * through the faculty, the committee on courses and the MQA.
 */
export function Versions({ course, work, t, canEdit }) {
    const v = work.versions;
    const start = useForm({ label: '', note: '' });
    const notes = useForm({ notes: Object.fromEntries(v.rows.map((r) => [r.id, r.change_note ?? ''])) });
    const stage = useForm({ stage: v.stage, accredited_on: v.accredited_on ?? '', accreditation_ends_on: v.accreditation_ends_on ?? '' });
    const revised = v.versions.length > 1;

    return (
        <div className="space-y-6" data-testid="course-versions">
            <section className="rounded-lg border bg-white p-4">
                <h2 className="mb-2 text-lg font-semibold">{t.stage_title}</h2>
                <form onSubmit={(e) => { e.preventDefault(); stage.post(`/curriculum/courses/${course.id}/stage`, { preserveScroll: true }); }} className="grid gap-3 sm:grid-cols-3" data-testid="stage-form">
                    <FormErrors errors={stage.errors} className="sm:col-span-3" />
                    <label className="block text-sm">
                        <span className="mb-1 block font-medium">{t.stage_title}</span>
                        <select className="form-input min-h-[2.75rem] w-full" value={stage.data.stage} disabled={!canEdit} onChange={(e) => stage.setData('stage', e.target.value)} data-testid="stage-select">
                            {work.stages.map((s) => <option key={s} value={s}>{t[`stage_${s}`]}</option>)}
                        </select>
                    </label>
                    <Field label={t.accredited_on} type="date" value={stage.data.accredited_on} onChange={(x) => stage.setData('accredited_on', x)} disabled={!canEdit} />
                    <Field label={t.accreditation_ends_on} type="date" value={stage.data.accreditation_ends_on} onChange={(x) => stage.setData('accreditation_ends_on', x)} disabled={!canEdit} />
                    {canEdit && <div className="sm:col-span-3"><button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={stage.processing} data-testid="stage-save">{t.save}</button></div>}
                </form>
            </section>
            <section>
                <h2 className="mb-2 text-lg font-semibold">{t.tab_versions}</h2>
                <p className="mb-3 text-sm text-gray-600">{t.versions_intro}</p>
                <ul className="mb-3 space-y-2">
                    {v.versions.map((x) => (
                        <li key={x.id} className="rounded-lg border bg-white p-3 text-sm" data-testid={`version-${x.number}`} data-current={x.is_current ? 'yes' : 'no'}>
                            <span className="font-semibold">{fillPhrase(t.version_n, { number: x.number })}</span>{x.is_current ? ` · ${t.version_current}` : ''}{x.label ? ` · ${x.label}` : ''}
                            <span className="block text-gray-600"><bdi dir="ltr">{x.created_at}</bdi>{x.note ? ` — ${x.note}` : ''}</span>
                        </li>
                    ))}
                </ul>
                {canEdit && (
                    <form onSubmit={(e) => { e.preventDefault(); start.post(`/curriculum/courses/${course.id}/versions`, { preserveScroll: true, onSuccess: () => start.reset() }); }} className="grid gap-3 rounded-lg border bg-white p-4 sm:grid-cols-2" data-testid="version-start">
                        <Field label={t.version_label} value={start.data.label} onChange={(x) => start.setData('label', x)} maxLength={80} />
                        <Field label={t.version_note} value={start.data.note} onChange={(x) => start.setData('note', x)} maxLength={2000} />
                        <div className="sm:col-span-2"><button type="submit" className="btn-secondary min-h-[2.75rem] w-full sm:w-auto" disabled={start.processing} data-testid="version-start-save">{t.version_start}</button></div>
                    </form>
                )}
            </section>
            <section>
                <h2 className="mb-2 text-lg font-semibold">{t.version_notes_title}</h2>
                {!revised ? <p className="rounded border bg-white p-3 text-sm text-gray-600" data-testid="version-notes-none">{t.version_notes_none}</p> : (
                    <form onSubmit={(e) => { e.preventDefault(); notes.post(`/curriculum/courses/${course.id}/versions/notes`, { preserveScroll: true }); }} className="space-y-3" data-testid="version-notes">
                        {v.rows.map((r) => (
                            <Field key={r.id} area label={r.subject} value={notes.data.notes[r.id]} onChange={(x) => notes.setData('notes', { ...notes.data.notes, [r.id]: x })} maxLength={2000} disabled={!canEdit} testid={`version-note-${r.id}`} />
                        ))}
                        {canEdit && <button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={notes.processing} data-testid="version-notes-save">{t.save}</button>}
                    </form>
                )}
            </section>
        </div>
    );
}

function Review({ r, t, canEdit }) {
    const form = useForm({ reply: r.reply ?? '' });
    const tone = { open: 'border-amber-300 bg-amber-50', answered: 'border-blue-200 bg-white', closed: 'border-gray-200 bg-gray-50' };

    return (
        <li className={`rounded-lg border p-3 text-sm ${tone[r.status]}`} data-testid={`review-${r.id}`} data-status={r.status}>
            <p className="mb-1 text-xs font-semibold uppercase text-gray-600">{t[`body_${r.body}`]} · {t[`status_${r.status}`]}{r.subject ? ` · ${r.subject}` : ''}</p>
            <p dir="auto" className="whitespace-pre-line">{r.comment}</p>
            <p className="mt-1 text-xs text-gray-500">{fillPhrase(t.review_by, { name: r.by, date: r.created_at })}</p>
            {r.reply && <p dir="auto" className="mt-2 whitespace-pre-line border-s-4 border-blue-300 ps-3"><span className="font-semibold">{t.review_reply}: </span>{r.reply}</p>}
            {canEdit && r.status !== 'closed' && (
                <form onSubmit={(e) => { e.preventDefault(); form.post(`/curriculum/reviews/${r.id}/reply`, { preserveScroll: true }); }} className="mt-2 space-y-2">
                    <Field area label={t.review_reply} value={form.data.reply} onChange={(x) => form.setData('reply', x)} maxLength={5000} testid={`review-reply-${r.id}`} />
                    <button type="submit" className="btn-secondary min-h-[2.75rem]" disabled={form.processing} data-testid={`review-reply-save-${r.id}`}>{t.review_reply_save}</button>
                </form>
            )}
            {canEdit && (
                <button type="button" className="btn-secondary mt-2 min-h-[2.75rem]" onClick={() => router.post(`/curriculum/reviews/${r.id}/status`, { closed: r.status !== 'closed' }, { preserveScroll: true })} data-testid={`review-toggle-${r.id}`}>
                    {r.status === 'closed' ? t.review_reopen : t.review_close}
                </button>
            )}
        </li>
    );
}

export function Reviews({ course, subjects, work, t, canEdit }) {
    const add = useForm({ body: 'faculty', subject_id: '', comment: '' });
    const round = useForm({ title: '', due_on: '', assignees: Object.fromEntries(subjects.map((s) => [s.id, ''])) });
    const createRound = (e) => {
        e.preventDefault();
        round.transform((d) => ({ ...d, assignees: Object.fromEntries(Object.entries(d.assignees).filter(([, v]) => v !== '').map(([k, v]) => [k, v === 'nobody' ? null : Number(v)])) }));
        round.post(`/curriculum/courses/${course.id}/rounds`, { preserveScroll: true, onSuccess: () => round.reset() });
    };

    return (
        <div className="space-y-6" data-testid="course-reviews">
            <section>
                <p className="mb-3 text-sm text-gray-600">{t.reviews_intro}</p>
                <a href={`/curriculum/courses/${course.id}/reviews/export`} className="btn-secondary mb-3 inline-flex min-h-[2.75rem] items-center text-sm" data-testid="export-reviews">{t.export_reviews}</a>
                {work.reviews.length === 0 ? <p className="mb-3 rounded border bg-white p-3 text-sm text-gray-600" data-testid="reviews-none">{t.reviews_none}</p> : (
                    <ul className="mb-4 space-y-2">{work.reviews.map((r) => <Review key={r.id} r={r} t={t} canEdit={canEdit} />)}</ul>
                )}
                <form onSubmit={(e) => { e.preventDefault(); add.post(`/curriculum/courses/${course.id}/reviews`, { preserveScroll: true, onSuccess: () => add.reset() }); }} className="grid gap-3 rounded-lg border bg-white p-4 sm:grid-cols-2" data-testid="review-new">
                    <FormErrors errors={add.errors} className="sm:col-span-2" />
                    <label className="block text-sm">
                        <span className="mb-1 block font-medium">{t.review_body}</span>
                        <select className="form-input min-h-[2.75rem] w-full" value={add.data.body} onChange={(e) => add.setData('body', e.target.value)} data-testid="review-body">
                            {work.bodies.map((b) => <option key={b} value={b}>{t[`body_${b}`]}</option>)}
                        </select>
                    </label>
                    <label className="block text-sm">
                        <span className="mb-1 block font-medium">{t.review_subject}</span>
                        <select className="form-input min-h-[2.75rem] w-full" value={add.data.subject_id} onChange={(e) => add.setData('subject_id', e.target.value)} data-testid="review-subject">
                            <option value="">{t.review_whole_course}</option>
                            {subjects.map((s) => <option key={s.id} value={s.id}>{s.code ? `${s.code} · ` : ''}{s.name}</option>)}
                        </select>
                    </label>
                    <div className="sm:col-span-2"><Field area label={t.review_comment} value={add.data.comment} onChange={(x) => add.setData('comment', x)} required maxLength={5000} testid="review-comment" /></div>
                    <div className="sm:col-span-2"><button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={add.processing} data-testid="review-add">{t.review_add}</button></div>
                </form>
            </section>
            <section>
                <h2 className="mb-2 text-lg font-semibold">{t.rounds_title}</h2>
                <p className="mb-3 text-sm text-gray-600">{t.rounds_intro}</p>
                {work.rounds.length === 0 ? <p className="mb-3 rounded border bg-white p-3 text-sm text-gray-600" data-testid="rounds-none">{t.rounds_none}</p> : work.rounds.map((r) => (
                    <div key={r.id} className="mb-4" data-testid={`round-${r.id}`}>
                        <h3 className="font-semibold" dir="auto">{r.title} {r.due_on && <span className={`text-sm ${r.overdue ? 'text-red-700' : 'text-gray-600'}`}>· <bdi dir="ltr">{r.due_on}</bdi>{r.overdue ? ` · ${t.round_overdue}` : ''}</span>}</h3>
                        <table className="table-stack w-full text-sm">
                            <thead><tr><th className="text-start">{t.subject_name}</th><th className="text-start">{t.col_assignee}</th><th className="text-start">{t.col_state}</th><th /></tr></thead>
                            <tbody>
                                {r.items.map((i) => (
                                    <tr key={i.id} className="border-t" data-testid={`round-item-${i.id}`} data-done={i.done_at ? 'yes' : 'no'}>
                                        <td data-label={t.subject_name} dir="auto">{i.subject}</td>
                                        <td data-label={t.col_assignee}>{i.assignee ?? t.round_unassigned}</td>
                                        <td data-label={t.col_state}>{i.done_at ? fillPhrase(t.round_done_on, { date: i.done_at }) : (r.overdue ? t.round_overdue : '—')}</td>
                                        <td data-label={t.round_mark_done}>
                                            {(canEdit || i.mine) && (
                                                <button type="button" className="btn-secondary min-h-[2.75rem]" onClick={() => router.post(`/curriculum/rounds/items/${i.id}/done`, { done: !i.done_at }, { preserveScroll: true })} data-testid={`round-done-${i.id}`}>
                                                    {i.done_at ? t.round_mark_undone : t.round_mark_done}
                                                </button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                ))}
                {canEdit && subjects.length > 0 && (
                    <form onSubmit={createRound} className="grid gap-3 rounded-lg border bg-white p-4 sm:grid-cols-2" data-testid="round-new">
                        <FormErrors errors={round.errors} className="sm:col-span-2" />
                        <Field label={t.round_title} value={round.data.title} onChange={(x) => round.setData('title', x)} required maxLength={160} testid="round-title" />
                        <Field label={t.round_due} type="date" value={round.data.due_on} onChange={(x) => round.setData('due_on', x)} testid="round-due" />
                        {subjects.map((s) => (
                            <label key={s.id} className="block text-sm">
                                <span className="mb-1 block font-medium" dir="auto">{s.code ? `${s.code} · ` : ''}{s.name}</span>
                                <select className="form-input min-h-[2.75rem] w-full" value={round.data.assignees[s.id] ?? ''} onChange={(e) => round.setData('assignees', { ...round.data.assignees, [s.id]: e.target.value })} data-testid={`round-assign-${s.id}`}>
                                    <option value="">{t.round_assign_nobody}</option>
                                    <option value="nobody">{t.round_unassigned}</option>
                                    {work.members.map((m) => <option key={m.user_id} value={m.user_id}>{m.name}</option>)}
                                </select>
                            </label>
                        ))}
                        <div className="sm:col-span-2"><button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={round.processing} data-testid="round-create">{t.round_create}</button></div>
                    </form>
                )}
            </section>
        </div>
    );
}
