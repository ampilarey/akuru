import { Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AppShell from '../../Layouts/AppShell';
import FormErrors from '../../Components/FormErrors';
import Tabs from '../../Components/Curriculum/Tabs';
import OrderedList, { Checks, Field } from '../../Components/Curriculum/OrderedList';
import CheckList from '../../Components/Curriculum/CheckList';

/**
 * Akuru Curriculum S2: one subject's record (CURRICULUM_BUILD_SPEC §5) — its
 * details, outcomes, weeks, assessment and texts, one tab each. Outcomes are
 * written once and chosen, never typed as numbers, wherever a week or a task
 * covers one. The weeks show their running totals beside what the subject
 * states, so a mismatch is seen while typing.
 */
const fill = (s, vars) => Object.entries(vars).reduce((out, [k, v]) => out.split(`:${k}`).join(String(v ?? '')), s || '');
const num = (v) => (v === '' || v === null || v === undefined ? 0 : Number(v));
const short = (text, n = 60) => (text.length > n ? `${text.slice(0, n)}…` : text);

function Lines({ label, values, onChange, testid, disabled, addLabel, removeLabel }) {
    return (
        <fieldset className="text-sm" data-testid={testid}>
            <legend className="mb-1 font-medium">{label}</legend>
            <ul className="space-y-2">
                {values.map((v, i) => (
                    <li key={i} className="flex gap-2">
                        <input className="form-input min-h-[2.75rem] w-full" dir="auto" value={v} disabled={disabled} maxLength={500} onChange={(e) => onChange(values.map((x, j) => (j === i ? e.target.value : x)))} data-testid={`${testid}-${i}`} />
                        {!disabled && <button type="button" className="btn-secondary min-h-[2.75rem] shrink-0" onClick={() => onChange(values.filter((_, j) => j !== i))} aria-label={removeLabel}>✕</button>}
                    </li>
                ))}
            </ul>
            {!disabled && <button type="button" className="btn-secondary mt-2 min-h-[2.75rem]" onClick={() => onChange([...values, ''])} data-testid={`${testid}-add`}>{addLabel}</button>}
        </fieldset>
    );
}

function Details({ subject, objectives, siblings, options, showMqa, t, canEdit }) {
    const form = useForm({
        code: subject.code ?? '', name: subject.name ?? '', name_alt: subject.name_alt ?? '', synopsis: subject.synopsis ?? '',
        credits: subject.credits, learning_hours: subject.learning_hours, contact_hours: subject.contact_hours ?? '',
        delivery_modes: subject.delivery_modes, lecturer_requirement: subject.lecturer_requirement ?? '', requisites_note: subject.requisites_note ?? '',
        year: subject.year ?? '', updated_on: subject.updated_on ?? '', semester: subject.semester ?? '', kind: subject.kind, elective_group: subject.elective_group ?? '',
        prerequisites: subject.prerequisites, corequisites: subject.corequisites, objective_ids: subject.objective_ids, vetters: subject.vetters, mqa: subject.mqa,
    });
    const set = (key) => (v) => form.setData(key, v);
    const sibs = siblings.map((s) => [s.id, `${s.code ? `${s.code} ` : ''}${s.name}`]);
    const submit = (e) => {
        e.preventDefault();
        form.post(`/curriculum/subjects/${subject.id}`, { preserveScroll: true });
    };
    const remove = () => {
        if (window.confirm(t.delete_subject_confirm)) router.post(`/curriculum/subjects/${subject.id}/delete`);
    };

    return (
        <form onSubmit={submit} className="grid gap-3 rounded-lg border bg-white p-4 sm:grid-cols-2" data-testid="subject-details">
            <fieldset disabled={!canEdit} className="contents">
                <Field label={t.subject_code} value={form.data.code} onChange={set('code')} maxLength={20} hint={t.subject_code_hint} testid="subject-code" />
                <Field label={t.subject_name} value={form.data.name} onChange={set('name')} required maxLength={200} testid="subject-name" />
                <div className="sm:col-span-2"><Field label={t.name_alt} value={form.data.name_alt} onChange={set('name_alt')} maxLength={200} /></div>
                <div className="sm:col-span-2"><Field area label={t.synopsis} value={form.data.synopsis} onChange={set('synopsis')} maxLength={5000} testid="subject-synopsis" /></div>
                <Field label={t.credits} type="number" min={1} max={120} value={form.data.credits} onChange={set('credits')} required testid="subject-credits" />
                <Field label={t.learning_hours} type="number" min={1} max={1200} value={form.data.learning_hours} onChange={set('learning_hours')} required hint={t.learning_hours_hint} testid="subject-learning-hours" />
                <Field label={t.contact_hours_stated} type="number" min={0} max={1200} value={form.data.contact_hours} onChange={set('contact_hours')} hint={t.contact_hours_hint} testid="subject-contact-hours" />
                <Field label={t.subject_year} type="number" min={1} max={8} value={form.data.year} onChange={set('year')} />
                <Field label={t.semester} type="number" min={1} max={12} value={form.data.semester} onChange={set('semester')} testid="subject-semester" />
                <label className="block text-sm">
                    <span className="mb-1 block font-medium">{t.kind}</span>
                    <select className="form-input w-full" value={form.data.kind} onChange={(e) => form.setData('kind', e.target.value)}>
                        <option value="core">{t.kind_core}</option>
                        <option value="elective">{t.kind_elective}</option>
                    </select>
                </label>
                {form.data.kind === 'elective' && <Field label={t.elective_group} value={form.data.elective_group} onChange={set('elective_group')} maxLength={60} />}
                <div className="sm:col-span-2"><Checks label={t.delivery_modes} options={options.delivery_modes.map((m) => [m, t[`delivery_${m}`]])} value={form.data.delivery_modes} onChange={set('delivery_modes')} testid="subject-delivery" disabled={!canEdit} /></div>
                <div className="sm:col-span-2"><Field area label={t.lecturer_requirement} value={form.data.lecturer_requirement} onChange={set('lecturer_requirement')} maxLength={2000} testid="subject-lecturer" /></div>
                <div className="sm:col-span-2">{sibs.length ? <Checks label={t.prerequisites} options={sibs} value={form.data.prerequisites} onChange={set('prerequisites')} testid="subject-prereqs" disabled={!canEdit} /> : <p className="text-sm"><span className="font-medium">{t.prerequisites}:</span> {t.requisites_none}</p>}</div>
                {sibs.length > 0 && <div className="sm:col-span-2"><Checks label={t.corequisites} options={sibs} value={form.data.corequisites} onChange={set('corequisites')} testid="subject-coreqs" disabled={!canEdit} /></div>}
                <div className="sm:col-span-2"><Field label={t.requisites_note} value={form.data.requisites_note} onChange={set('requisites_note')} maxLength={200} /></div>
                {objectives.length > 0 && <div className="sm:col-span-2"><Checks label={t.objectives_served} options={objectives.map((o, i) => [o.id, `${i + 1}. ${short(o.text)}`])} value={form.data.objective_ids} onChange={set('objective_ids')} testid="subject-objectives" disabled={!canEdit} /></div>}
                <fieldset className="grid gap-3 sm:col-span-2 sm:grid-cols-2">
                    <legend className="mb-1 text-sm font-medium">{t.vetters}</legend>
                    {form.data.vetters.map((v, i) => (
                        <div key={i} className="grid gap-2 rounded border p-2">
                            <Field label={t.vetter_name} value={v.name} onChange={(x) => form.setData('vetters', form.data.vetters.map((w, j) => (j === i ? { ...w, name: x } : w)))} maxLength={160} />
                            <Field label={t.vetter_title} value={v.title} onChange={(x) => form.setData('vetters', form.data.vetters.map((w, j) => (j === i ? { ...w, title: x } : w)))} maxLength={160} />
                        </div>
                    ))}
                </fieldset>
                <Field label={t.updated_on} type="date" value={form.data.updated_on} onChange={set('updated_on')} />
                {showMqa && (
                    <fieldset className="grid gap-3 sm:col-span-2" data-testid="subject-mqa">
                        <legend className="mb-1 text-sm font-semibold">{t.mqa_heading}</legend>
                        {options.mqa_fields.map((k) => <Field key={k} area label={t[`mqa_${k}`]} value={form.data.mqa[k]} onChange={(x) => form.setData('mqa', { ...form.data.mqa, [k]: x })} maxLength={3000} />)}
                    </fieldset>
                )}
            </fieldset>
            {canEdit && (
                <div className="flex flex-wrap gap-3 sm:col-span-2">
                    <button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing} data-testid="subject-save">{t.save}</button>
                    <button type="button" className="btn-secondary min-h-[2.75rem] w-full text-red-700 sm:w-auto" onClick={remove} data-testid="subject-delete">{t.delete_subject}</button>
                </div>
            )}
            <FormErrors errors={form.errors} className="sm:col-span-2" />
        </form>
    );
}

function Outcomes({ subject, outcomes, options, t, canEdit }) {
    const form = useForm({ items: outcomes.map((o) => ({ id: o.id, text: o.text, domains: o.domains })) });
    const domains = options.domains.map((d) => [d, t[`domain_${d}`]]);

    return (
        <div data-testid="subject-outcomes">
            <p className="mb-3 text-sm text-gray-600">{t.outcomes_intro}</p>
            {form.data.items.length === 0 && <p className="mb-3 rounded border bg-white p-3 text-sm text-gray-600">{t.outcomes_none}</p>}
            <OrderedList items={form.data.items} onChange={(items) => form.setData('items', items)} blank={{ text: '', domains: [] }} t={t} testid="outcome" editable={canEdit}
                renderRow={(item, i, update) => (
                    <div className="space-y-2">
                        <Field area label={fill(t.outcome_n, { n: i + 1 })} value={item.text} onChange={(v) => update({ text: v })} maxLength={1000} disabled={!canEdit} testid={`outcome-text-${i}`} />
                        <Checks label={t.domains} options={domains} value={item.domains} onChange={(v) => update({ domains: v })} testid={`outcome-domains-${i}`} disabled={!canEdit} />
                    </div>
                )} />
            {canEdit && <button type="button" className="btn-primary mt-4 min-h-[2.75rem] w-full sm:w-auto" onClick={() => form.post(`/curriculum/subjects/${subject.id}/outcomes`, { preserveScroll: true })} disabled={form.processing} data-testid="outcomes-save">{t.save}</button>}
            <FormErrors errors={form.errors} className="mt-2" />
        </div>
    );
}

function WeekForm({ subject, week, outcomes, t, canEdit, onClose }) {
    const form = useForm({
        topic: week.topic ?? '', pedagogy: week.pedagogy ?? '', credits: week.credits ?? '', learning_hours: week.learning_hours ?? '', contact_hours: week.contact_hours ?? '',
        f2f_hours: week.f2f_hours ?? '', block_label: week.block_label ?? '', block_hours: week.block_hours ?? '', sync_hours: week.sync_hours ?? '', async_hours: week.async_hours ?? '',
        is_review: week.is_review, subtopics: week.subtopics, objectives: week.objectives, readings: week.readings, outcome_ids: week.outcome_ids,
    });
    const set = (key) => (v) => form.setData(key, v);
    const save = (e) => {
        e.preventDefault();
        form.post(`/curriculum/subjects/${subject.id}/weeks/${week.number}`, { preserveScroll: true, onSuccess: onClose });
    };
    const hours = [['credits', 'week_credits'], ['learning_hours', 'week_learning_hours'], ['contact_hours', 'week_contact_hours'], ['f2f_hours', 'f2f_hours'], ['sync_hours', 'sync_hours'], ['async_hours', 'async_hours'], ['block_hours', 'block_hours']];

    return (
        <form onSubmit={save} className="mt-3 grid gap-3 border-t pt-3" data-testid={`week-form-${week.number}`}>
            <fieldset disabled={!canEdit} className="contents">
                <Field area label={t.topic} value={form.data.topic} onChange={set('topic')} maxLength={2000} testid="week-topic" />
                <Field label={t.pedagogy} value={form.data.pedagogy} onChange={set('pedagogy')} maxLength={200} testid="week-pedagogy" />
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    {hours.map(([k, label]) => <Field key={k} label={t[label]} type="number" min={0} max={999} step="0.1" value={form.data[k]} onChange={set(k)} testid={`week-${k}`} />)}
                </div>
                <Field label={t.block_label} value={form.data.block_label} onChange={set('block_label')} maxLength={120} hint={t.block_label_hint} />
                <label className="flex min-h-[2.75rem] items-center gap-2 text-sm"><input type="checkbox" checked={!!form.data.is_review} onChange={(e) => form.setData('is_review', e.target.checked)} data-testid="week-review" /> {t.is_review}</label>
                <Lines label={t.subtopics} values={form.data.subtopics} onChange={set('subtopics')} testid="week-subtopic" disabled={!canEdit} addLabel={t.add_line} removeLabel={t.delete_item} />
                <Lines label={t.lesson_objectives} values={form.data.objectives} onChange={set('objectives')} testid="week-objective" disabled={!canEdit} addLabel={t.add_line} removeLabel={t.delete_item} />
                {outcomes.length > 0
                    ? <Checks label={t.outcomes_covered} options={outcomes.map((o) => [o.id, `${o.number}. ${short(o.text, 40)}`])} value={form.data.outcome_ids} onChange={set('outcome_ids')} testid="week-outcomes" disabled={!canEdit} />
                    : <p className="rounded border bg-amber-50 p-2 text-sm">{t.outcomes_first}</p>}
                <fieldset className="text-sm" data-testid="week-readings">
                    <legend className="mb-1 font-medium">{t.readings}</legend>
                    <ul className="space-y-2">
                        {form.data.readings.map((r, i) => (
                            <li key={i} className="grid grid-cols-[1fr_6rem_auto] gap-2">
                                <input className="form-input min-h-[2.75rem]" dir="auto" value={r.text} maxLength={500} onChange={(e) => form.setData('readings', form.data.readings.map((x, j) => (j === i ? { ...x, text: e.target.value } : x)))} aria-label={t.readings} data-testid={`week-reading-${i}`} />
                                <input className="form-input min-h-[2.75rem]" dir="ltr" value={r.pages} maxLength={40} placeholder={t.reading_pages} onChange={(e) => form.setData('readings', form.data.readings.map((x, j) => (j === i ? { ...x, pages: e.target.value } : x)))} aria-label={t.reading_pages} />
                                {canEdit && <button type="button" className="btn-secondary min-h-[2.75rem]" onClick={() => form.setData('readings', form.data.readings.filter((_, j) => j !== i))} aria-label={t.delete_item}>✕</button>}
                            </li>
                        ))}
                    </ul>
                    {canEdit && <button type="button" className="btn-secondary mt-2 min-h-[2.75rem]" onClick={() => form.setData('readings', [...form.data.readings, { text: '', pages: '' }])} data-testid="week-reading-add">{t.add_line}</button>}
                </fieldset>
            </fieldset>
            {canEdit && <button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing} data-testid="week-save">{t.save_week}</button>}
            <FormErrors errors={form.errors} />
        </form>
    );
}

function Weeks({ subject, weeks, outcomes, totals, t, canEdit }) {
    const [open, setOpen] = useState(null);
    const rows = [
        [t.week_credits, totals.credits, subject.credits, 'credits'],
        [t.week_learning_hours, totals.learning_hours, subject.learning_hours, 'learning_hours'],
        [t.week_contact_hours, totals.contact_hours, subject.contact_hours, 'contact_hours'],
    ];

    return (
        <div data-testid="subject-weeks">
            <p className="mb-3 text-sm text-gray-600">{t.weeks_intro}</p>
            <div className="mb-4 grid grid-cols-3 gap-2 rounded-lg border bg-white p-3 text-sm" data-testid="week-totals">
                <span className="col-span-3 font-semibold">{t.totals}</span>
                {rows.map(([label, got, want, key]) => {
                    const off = want !== null && want !== undefined && num(got) !== num(want);
                    return (
                        <span key={label} className={off ? 'font-semibold text-red-700' : 'text-gray-800'} data-off={off ? 'yes' : 'no'} data-testid={`total-${key}`}>
                            {label}<br /><bdi>{want === null || want === undefined ? got : fill(t.totals_of, { got, want })}</bdi>
                        </span>
                    );
                })}
            </div>
            <ol className="space-y-2">
                {weeks.map((w) => (
                    <li key={w.number} className="rounded-lg border bg-white p-3" data-testid={`week-${w.number}`} data-filled={w.topic ? 'yes' : 'no'}>
                        <button type="button" className="flex min-h-[2.75rem] w-full items-center justify-between gap-2 text-start" onClick={() => setOpen(open === w.number ? null : w.number)} aria-expanded={open === w.number} data-testid={`week-open-${w.number}`}>
                            <span>
                                <span className="font-semibold">{fill(t.week_n, { n: w.number })}</span>{' '}
                                <span className="text-gray-700" dir="auto">{w.topic ? short(w.topic, 70) : <em className="text-gray-400">{t.week_empty}</em>}</span>
                            </span>
                            <bdi dir="ltr" className="shrink-0 text-xs text-gray-500">{num(w.credits)} · {num(w.learning_hours)} · {num(w.contact_hours)}</bdi>
                        </button>
                        {open === w.number && <WeekForm key={`${w.number}-${w.topic}`} subject={subject} week={w} outcomes={outcomes} t={t} canEdit={canEdit} onClose={() => setOpen(null)} />}
                    </li>
                ))}
            </ol>
        </div>
    );
}

function Assessments({ subject, assessments, outcomes, options, t, canEdit }) {
    const form = useForm({ items: assessments.map((a) => ({ ...a, weight: a.weight ?? '', aided: a.aided ?? '' })) });
    const total = form.data.items.reduce((sum, a) => sum + num(a.weight), 0);
    const picks = outcomes.map((o) => [o.id, `${o.number}`]);

    return (
        <div data-testid="subject-assessments">
            <p className="mb-3 text-sm text-gray-600">{t.assessment_intro}</p>
            <p className={`mb-3 text-sm font-semibold ${total === 100 ? 'text-gray-800' : 'text-red-700'}`} data-testid="weight-total">{fill(t.weight_total, { total })}</p>
            {form.data.items.length === 0 && <p className="mb-3 rounded border bg-white p-3 text-sm text-gray-600">{t.assessment_none}</p>}
            <OrderedList items={form.data.items} onChange={(items) => form.setData('items', items)} blank={{ task: '', type: '', length: '', weight: '', due: '', aided: '', details: '', outcome_ids: [] }} t={t} testid="assessment" editable={canEdit}
                renderRow={(a, i, update) => (
                    <fieldset disabled={!canEdit} className="grid gap-2 sm:grid-cols-3">
                        <div className="sm:col-span-2"><Field label={t.task} value={a.task} onChange={(v) => update({ task: v })} maxLength={200} testid={`assessment-task-${i}`} /></div>
                        <Field label={t.task_type} value={a.type} onChange={(v) => update({ type: v })} maxLength={40} />
                        <Field label={t.length} value={a.length} onChange={(v) => update({ length: v })} maxLength={80} />
                        <Field label={t.weight} type="number" min={0} max={100} step="0.5" value={a.weight} onChange={(v) => update({ weight: v })} testid={`assessment-weight-${i}`} />
                        <Field label={t.due} value={a.due} onChange={(v) => update({ due: v })} maxLength={80} />
                        <label className="block text-sm">
                            <span className="mb-1 block font-medium">{t.aided}</span>
                            <select className="form-input w-full" value={a.aided} onChange={(e) => update({ aided: e.target.value })}>
                                <option value="">—</option>
                                {options.aided.map((k) => <option key={k} value={k}>{t[`aided_${k}`]}</option>)}
                            </select>
                        </label>
                        <div className="sm:col-span-3"><Field area label={t.details} value={a.details} onChange={(v) => update({ details: v })} maxLength={5000} /></div>
                        <div className="sm:col-span-3">{picks.length ? <Checks label={t.outcomes_covered} options={picks} value={a.outcome_ids} onChange={(v) => update({ outcome_ids: v })} testid={`assessment-outcomes-${i}`} disabled={!canEdit} /> : <p className="rounded border bg-amber-50 p-2 text-sm">{t.outcomes_first}</p>}</div>
                    </fieldset>
                )} />
            {canEdit && <button type="button" className="btn-primary mt-4 min-h-[2.75rem] w-full sm:w-auto" onClick={() => form.post(`/curriculum/subjects/${subject.id}/assessments`, { preserveScroll: true })} disabled={form.processing} data-testid="assessments-save">{t.save}</button>}
            <FormErrors errors={form.errors} className="mt-2" />
        </div>
    );
}

function Texts({ subject, texts, options, t, canEdit }) {
    const form = useForm({ items: texts.map((x) => ({ ...x, author: x.author ?? '', year: x.year ?? '', publisher: x.publisher ?? '', edition_note: x.edition_note ?? '' })) });

    return (
        <div data-testid="subject-texts">
            <p className="mb-3 text-sm text-gray-600">{t.texts_intro}</p>
            {form.data.items.length === 0 && <p className="mb-3 rounded border bg-white p-3 text-sm text-gray-600">{t.texts_none}</p>}
            <OrderedList items={form.data.items} onChange={(items) => form.setData('items', items)} blank={{ kind: 'core', author: '', title: '', year: '', publisher: '', edition_note: '' }} t={t} testid="text" editable={canEdit}
                renderRow={(x, i, update) => (
                    <fieldset disabled={!canEdit} className="grid gap-2 sm:grid-cols-3">
                        <label className="block text-sm">
                            <span className="mb-1 block font-medium">{t.text_kind}</span>
                            <select className="form-input w-full" value={x.kind} onChange={(e) => update({ kind: e.target.value })} data-testid={`text-kind-${i}`}>
                                {options.text_kinds.map((k) => <option key={k} value={k}>{t[`text_kind_${k}`]}</option>)}
                            </select>
                        </label>
                        <Field label={t.author} value={x.author} onChange={(v) => update({ author: v })} maxLength={200} testid={`text-author-${i}`} />
                        <Field label={t.text_year} type="number" min={1000} max={2100} value={x.year} onChange={(v) => update({ year: v })} testid={`text-year-${i}`} />
                        <div className="sm:col-span-3"><Field label={t.text_title} value={x.title} onChange={(v) => update({ title: v })} maxLength={300} testid={`text-title-${i}`} /></div>
                        <Field label={t.publisher} value={x.publisher} onChange={(v) => update({ publisher: v })} maxLength={200} />
                        <Field label={t.edition_note} value={x.edition_note} onChange={(v) => update({ edition_note: v })} maxLength={120} hint={t.edition_note_hint} />
                    </fieldset>
                )} />
            {canEdit && <button type="button" className="btn-primary mt-4 min-h-[2.75rem] w-full sm:w-auto" onClick={() => form.post(`/curriculum/subjects/${subject.id}/texts`, { preserveScroll: true })} disabled={form.processing} data-testid="texts-save">{t.save}</button>}
            <FormErrors errors={form.errors} className="mt-2" />
        </div>
    );
}

const SUBJECT_TABS = ['weeks', 'outcomes', 'details', 'assessment', 'texts', 'checks', 'documents'];

function Documents({ subject, documents, errors, t, canEdit, onChecks }) {
    const [busy, setBusy] = useState(null);
    const page = usePage();
    const make = (format) => router.post(`/curriculum/subjects/${subject.id}/documents`, { format }, { preserveScroll: true, onStart: () => setBusy(format), onFinish: () => setBusy(null) });
    const problem = page.props.errors?.document;

    return (
        <div data-testid="subject-documents">
            <p className="mb-3 text-sm text-gray-600">{t.documents_intro}</p>
            {problem && <p className="mb-3 rounded border border-red-300 bg-red-50 p-3 text-sm" role="alert" data-testid="document-error">{problem}</p>}
            <div className="mb-6 rounded-lg border bg-white p-4">
                <h2 className="mb-2 font-semibold">{t.document_d1}</h2>
                {errors > 0 ? (
                    <div className="rounded border border-red-300 bg-red-50 p-3 text-sm" data-testid="documents-blocked">
                        <p>{fill(t.document_blocked_short, { count: errors })}</p>
                        <button type="button" className="btn-secondary mt-2 min-h-[2.75rem]" onClick={onChecks}>{t.tab_checks}</button>
                    </div>
                ) : canEdit ? (
                    <div className="flex flex-col gap-2 sm:flex-row">
                        <button type="button" className="btn-primary min-h-[2.75rem]" disabled={busy !== null} onClick={() => make('docx')} data-testid="make-docx">{t.make_docx}</button>
                        <button type="button" className="btn-secondary min-h-[2.75rem]" disabled={busy !== null} onClick={() => make('pdf')} data-testid="make-pdf">{t.make_pdf}</button>
                    </div>
                ) : <p className="text-sm text-gray-600">{t.documents_read_only}</p>}
            </div>
            <h2 className="mb-2 text-lg font-semibold">{t.documents_made}</h2>
            {documents.length === 0 ? <p className="rounded border bg-white p-3 text-sm text-gray-600" data-testid="documents-none">{t.documents_none}</p> : (
                <table className="table-stack w-full text-sm">
                    <thead><tr><th className="text-start">{t.col_document}</th><th className="text-start">{t.col_format}</th><th className="text-start">{t.col_made}</th><th /></tr></thead>
                    <tbody>
                        {documents.map((d) => (
                            <tr key={d.id} className="border-t" data-testid={`document-${d.id}`} data-format={d.format}>
                                <td data-label={t.col_document}>{t.document_d1}</td>
                                <td data-label={t.col_format}>{d.format === 'pdf' ? 'PDF' : 'Word'} · <bdi dir="ltr">{Math.max(1, Math.round(d.size / 1024))} KB</bdi></td>
                                <td data-label={t.col_made}><bdi dir="ltr">{d.created_at}</bdi></td>
                                <td data-label={t.download}><a href={`/curriculum/documents/${d.id}`} className="btn-secondary inline-flex min-h-[2.75rem] items-center" data-testid={`document-download-${d.id}`}>{t.download}</a></td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
        </div>
    );
}
const startTab = (tabs, fallback) => {
    const asked = typeof window === 'undefined' ? null : new URLSearchParams(window.location.search).get('tab');
    return tabs.includes(asked) ? asked : fallback;
};

export default function Subject({ subject, course, objectives = [], siblings = [], outcomes = [], weeks = [], assessments = [], texts = [], totals, checks, documents = [], can_edit: canEdit, show_mqa: showMqa, options, t = {} }) {
    const [tab, setTab] = useState(() => startTab(SUBJECT_TABS, 'weeks'));
    const go = (f) => (f.tab === 'clauses' ? `/curriculum/courses/${course.id}?tab=clauses` : () => setTab(f.tab));
    const errors = checks?.counts?.error ?? 0;
    const title = `${subject.code ? `${subject.code} · ` : ''}${subject.name}`;

    return (
        <AppShell title={title}>
            <p className="mb-3 text-sm text-gray-600" dir="auto">{course.title}{course.short_name ? ` (${course.short_name})` : ''}</p>
            <Link href={`/curriculum/courses/${course.id}`} className="btn-secondary mb-4 inline-flex min-h-[2.75rem] items-center text-sm" data-testid="back-course">{t.back_course}</Link>
            <Tabs label={title} current={tab} onChange={setTab} tabs={[['weeks', t.tab_weeks], ['outcomes', t.tab_outcomes], ['details', t.tab_details], ['assessment', t.tab_assessment], ['texts', t.tab_texts], ['checks', errors ? `${t.tab_checks} (${errors})` : t.tab_checks], ['documents', t.tab_documents]]} />
            <section data-phone-main data-testid={`subject-page-${tab}`}>
                {tab === 'details' && <Details subject={subject} objectives={objectives} siblings={siblings} options={options} showMqa={showMqa} t={t} canEdit={canEdit} />}
                {tab === 'outcomes' && <Outcomes key={outcomes.map((o) => o.id).join()} subject={subject} outcomes={outcomes} options={options} t={t} canEdit={canEdit} />}
                {tab === 'weeks' && <Weeks subject={subject} weeks={weeks} outcomes={outcomes} totals={totals} t={t} canEdit={canEdit} />}
                {tab === 'assessment' && <Assessments key={assessments.map((a) => a.id).join()} subject={subject} assessments={assessments} outcomes={outcomes} options={options} t={t} canEdit={canEdit} />}
                {tab === 'checks' && checks && <><p className="mb-3 text-sm text-gray-600">{t.checks_intro}</p><CheckList checks={checks} t={t} go={go} /></>}
                {tab === 'documents' && <Documents subject={subject} documents={documents} errors={errors} t={t} canEdit={canEdit} onChecks={() => setTab('checks')} />}
                {tab === 'texts' && <Texts key={texts.map((x) => x.id).join()} subject={subject} texts={texts} options={options} t={t} canEdit={canEdit} />}
            </section>
        </AppShell>
    );
}
