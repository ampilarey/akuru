import { Link, router, useForm } from '@inertiajs/react';
import AppShell from '../../Layouts/AppShell';
import FormErrors from '../../Components/FormErrors';

/**
 * Akuru Curriculum S8: one old outline's proposed values, each beside the
 * passage of the file it came from. A value is kept only if it is ticked;
 * every one can be corrected first. Saving makes a subject from the ticked
 * values and nothing else.
 */
const SUBJECT_FIELDS = ['code', 'name', 'name_alt', 'synopsis', 'credits', 'learning_hours', 'contact_hours', 'lecturer_requirement', 'year', 'semester'];
const LONG = ['synopsis', 'lecturer_requirement'];

function Source({ text, t }) {
    if (!text) return null;
    return <p className="mt-1 rounded bg-gray-50 p-2 text-xs text-gray-600" dir="auto"><span className="font-semibold">{t.import_source}: </span>{text}</p>;
}

function Tick({ checked, onChange, testid }) {
    return <input type="checkbox" className="h-6 w-6 shrink-0" checked={checked} onChange={(e) => onChange(e.target.checked)} data-testid={testid} />;
}

export default function Import({ id, name, status, error, proposal, course_id: courseId, can_edit: canEdit, t = {} }) {
    const p = proposal ?? { subject: {}, outcomes: [], weeks: [], assessments: [], texts: [] };
    const form = useForm({
        subject: Object.fromEntries(SUBJECT_FIELDS.map((k) => [k, { keep: false, value: p.subject?.[k]?.value ?? '' }])),
        outcomes: (p.outcomes ?? []).map((o) => ({ keep: false, ...o })),
        weeks: (p.weeks ?? []).map((w) => ({ keep: false, ...w })),
        assessments: (p.assessments ?? []).map((a) => ({ keep: false, ...a })),
        texts: (p.texts ?? []).map((x) => ({ keep: false, ...x })),
    });
    const setSubject = (k, patch) => form.setData('subject', { ...form.data.subject, [k]: { ...form.data.subject[k], ...patch } });
    const setItem = (list, i, patch) => form.setData(list, form.data[list].map((x, j) => (j === i ? { ...x, ...patch } : x)));
    const tickAll = (list) => form.setData(list, form.data[list].map((x) => ({ ...x, keep: true })));
    const save = (e) => {
        e.preventDefault();
        form.transform((d) => ({
            subject: Object.fromEntries(Object.entries(d.subject).filter(([, v]) => v.keep).map(([k, v]) => [k, v.value])),
            ...Object.fromEntries(['outcomes', 'weeks', 'assessments', 'texts'].map((l) => [l, d[l].filter((x) => x.keep).map(({ keep, source, ...rest }) => rest)])),
        }));
        form.post(`/curriculum/imports/${id}/accept`);
    };
    const list = (key, render) => (
        <section className="rounded-lg border bg-white p-4" data-testid={`import-part-${key}`}>
            <div className="mb-2 flex flex-wrap items-center justify-between gap-2">
                <h2 className="text-lg font-semibold">{t[`import_part_${key}`]}</h2>
                {canEdit && form.data[key].length > 0 && <button type="button" className="btn-secondary min-h-[2.75rem]" onClick={() => tickAll(key)} data-testid={`import-tick-${key}`}>{t.import_accept_all}</button>}
            </div>
            <ol className="space-y-3">{form.data[key].map((item, i) => <li key={i} className="flex gap-3 border-t pt-3"><Tick checked={item.keep} onChange={(v) => setItem(key, i, { keep: v })} testid={`import-keep-${key}-${i}`} /><div className="min-w-0 flex-1">{render(item, i)}<Source text={item.source} t={t} /></div></li>)}</ol>
        </section>
    );
    const input = (value, onChange, props = {}) => <input className="form-input min-h-[2.75rem] w-full" dir="auto" value={value ?? ''} onChange={(e) => onChange(e.target.value)} {...props} />;

    return (
        <AppShell title={name}>
            <Link href={`/curriculum/courses/${courseId}?tab=import`} className="btn-secondary mb-4 inline-flex min-h-[2.75rem] items-center text-sm">{t.tab_import}</Link>
            {status !== 'proposed' ? (
                <p className="rounded border bg-white p-3 text-sm" data-phone-main data-testid="import-not-ready">{status === 'failed' ? error : status === 'saved' ? t.import_status_saved : t.import_waiting}</p>
            ) : (
                <form onSubmit={save} className="space-y-4" data-phone-main data-testid="import-review">
                    <p className="text-sm text-gray-600">{t.import_review_intro}</p>
                    <FormErrors errors={form.errors} />
                    <section className="rounded-lg border bg-white p-4" data-testid="import-part-subject">
                        <h2 className="mb-2 text-lg font-semibold">{t.import_part_subject}</h2>
                        <ul className="space-y-3">
                            {SUBJECT_FIELDS.map((k) => (
                                <li key={k} className="flex gap-3 border-t pt-3">
                                    <Tick checked={form.data.subject[k].keep} onChange={(v) => setSubject(k, { keep: v })} testid={`import-keep-subject-${k}`} />
                                    <label className="block min-w-0 flex-1 text-sm">
                                        <span className="mb-1 block font-medium">{t[`import_field_${k}`]}</span>
                                        {LONG.includes(k)
                                            ? <textarea className="form-input w-full" rows={3} dir="auto" value={form.data.subject[k].value} onChange={(e) => setSubject(k, { value: e.target.value })} data-testid={`import-subject-${k}`} />
                                            : input(form.data.subject[k].value, (v) => setSubject(k, { value: v }), { 'data-testid': `import-subject-${k}` })}
                                        <Source text={p.subject?.[k]?.source} t={t} />
                                    </label>
                                </li>
                            ))}
                        </ul>
                    </section>
                    {list('outcomes', (o, i) => input(o.text, (v) => setItem('outcomes', i, { text: v }), { 'aria-label': `${t.import_part_outcomes} ${i + 1}` }))}
                    {list('weeks', (w, i) => (
                        <div className="space-y-1 text-sm">
                            <p className="font-semibold">{t.week_n ? t.week_n.replace(':n', w.number) : w.number}</p>
                            {input(w.topic, (v) => setItem('weeks', i, { topic: v }), { 'aria-label': t.topic })}
                            <p className="text-gray-600" dir="auto">{(w.subtopics ?? []).join(' · ')}</p>
                        </div>
                    ))}
                    {list('assessments', (a, i) => (
                        <div className="space-y-1 text-sm">
                            {input(a.task, (v) => setItem('assessments', i, { task: v }), { 'aria-label': t.task })}
                            <p className="text-gray-600" dir="auto">{[a.type, a.length, a.weight && `${a.weight}%`, a.due, a.aided].filter(Boolean).join(' · ')}</p>
                        </div>
                    ))}
                    {list('texts', (x, i) => (
                        <div className="space-y-1 text-sm">
                            {input(x.title, (v) => setItem('texts', i, { title: v }), { 'aria-label': t.text_title })}
                            <p className="text-gray-600" dir="auto">{[x.kind, x.author, x.year, x.publisher].filter(Boolean).join(' · ')}</p>
                        </div>
                    ))}
                    {canEdit && (
                        <div className="flex flex-col gap-2 sm:flex-row">
                            <button type="submit" className="btn-primary min-h-[2.75rem]" disabled={form.processing} data-testid="import-save">{t.import_save}</button>
                            <button type="button" className="btn-secondary min-h-[2.75rem]" onClick={() => router.post(`/curriculum/imports/${id}/discard`)} data-testid="import-discard">{t.import_discard}</button>
                        </div>
                    )}
                </form>
            )}
        </AppShell>
    );
}
