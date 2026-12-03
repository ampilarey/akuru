import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AppShell from '../../Layouts/AppShell';
import FormErrors from '../../Components/FormErrors';
import Tabs from '../../Components/Curriculum/Tabs';
import CheckList, { fillPhrase } from '../../Components/Curriculum/CheckList';
import DocumentPanel from '../../Components/Curriculum/DocumentPanel';
import { Reviews, Versions } from '../../Components/Curriculum/CourseWork';
import ImportPanel from '../../Components/Curriculum/ImportPanel';
import { CourseAssist } from '../../Components/Curriculum/AssistPanel';
import OrderedList, { Checks, Field } from '../../Components/Curriculum/OrderedList';

/**
 * Akuru Curriculum S2: one course — its details, its objectives, its
 * subjects by semester, and the standard text every subject prints. A
 * reviewer reads it all; an owner or editor changes it.
 */
const fill = (s, vars) => Object.entries(vars).reduce((out, [k, v]) => out.split(`:${k}`).join(String(v ?? '')), s || '');

function Details({ course, options, t, canEdit }) {
    const form = useForm({
        title: course.title ?? '', short_name: course.short_name ?? '', faculty: course.faculty ?? '', department: course.department ?? '',
        mnqf_level: course.mnqf_level ?? '', qualification_type: course.qualification_type ?? '',
        study_modes: course.study_modes ?? [], delivery_modes: course.delivery_modes ?? [],
        duration: { full_time_years: '', full_time_semesters: '', part_time_years: '', part_time_semesters: '', ...(course.duration ?? {}) },
        start_term: course.start_term ?? '', leader: { name: '', office_phone: '', mobile: '', email: '', ...(course.leader ?? {}) },
        entry_general: course.entry_general ?? '', entry_alternative: course.entry_alternative ?? '',
    });
    const set = (key) => (v) => form.setData(key, v);
    const setIn = (key, sub) => (v) => form.setData(key, { ...form.data[key], [sub]: v });
    const submit = (e) => {
        e.preventDefault();
        form.post(`/curriculum/courses/${course.id}`, { preserveScroll: true });
    };

    return (
        <form onSubmit={submit} className="grid gap-3 rounded-lg border bg-white p-4 sm:grid-cols-2" data-testid="course-details">
            <fieldset disabled={!canEdit} className="contents">
                <div className="sm:col-span-2"><Field label={t.course_title_label} value={form.data.title} onChange={set('title')} required maxLength={200} testid="course-title" /></div>
                <Field label={t.short_name} value={form.data.short_name} onChange={set('short_name')} maxLength={40} />
                <Field label={t.faculty} value={form.data.faculty} onChange={set('faculty')} maxLength={160} testid="course-faculty" />
                <Field label={t.department} value={form.data.department} onChange={set('department')} maxLength={160} />
                <label className="block text-sm">
                    <span className="mb-1 block font-medium">{t.qualification_type}</span>
                    <select className="form-input w-full" value={form.data.qualification_type} onChange={(e) => form.setData('qualification_type', e.target.value)}>
                        <option value="">—</option>
                        {options.qualification_types.map((q) => <option key={q} value={q}>{t[`qtype_${q}`]}</option>)}
                    </select>
                </label>
                <Field label={t.mnqf_level} type="number" min={1} max={10} value={form.data.mnqf_level} onChange={set('mnqf_level')} />
                <Field label={t.start_term} value={form.data.start_term} onChange={set('start_term')} maxLength={60} />
                <div className="sm:col-span-2"><Checks label={t.study_modes} options={options.study_modes.map((m) => [m, t[`study_${m}`]])} value={form.data.study_modes} onChange={set('study_modes')} testid="study-modes" disabled={!canEdit} /></div>
                <div className="sm:col-span-2"><Checks label={t.delivery_modes} options={options.delivery_modes.map((m) => [m, t[`delivery_${m}`]])} value={form.data.delivery_modes} onChange={set('delivery_modes')} testid="delivery-modes" disabled={!canEdit} /></div>
                <fieldset className="grid grid-cols-2 gap-3 sm:col-span-2 sm:grid-cols-4">
                    <legend className="mb-1 text-sm font-medium">{t.duration}</legend>
                    {['full_time_years', 'full_time_semesters', 'part_time_years', 'part_time_semesters'].map((k) => (
                        <Field key={k} label={t[`duration_${k}`]} type="number" min={0} max={20} step="0.5" value={form.data.duration[k]} onChange={setIn('duration', k)} />
                    ))}
                </fieldset>
                <fieldset className="grid gap-3 sm:col-span-2 sm:grid-cols-2">
                    <legend className="mb-1 text-sm font-medium">{t.leader}</legend>
                    {['name', 'office_phone', 'mobile', 'email'].map((k) => (
                        <Field key={k} label={t[`leader_${k}`]} type={k === 'email' ? 'email' : k === 'name' ? 'text' : 'tel'} value={form.data.leader[k]} onChange={setIn('leader', k)} maxLength={190} />
                    ))}
                </fieldset>
                <div className="sm:col-span-2"><Field area label={t.entry_general} value={form.data.entry_general} onChange={set('entry_general')} maxLength={5000} /></div>
                <div className="sm:col-span-2"><Field area label={t.entry_alternative} value={form.data.entry_alternative} onChange={set('entry_alternative')} maxLength={5000} /></div>
            </fieldset>
            {canEdit && <div className="sm:col-span-2"><button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing} data-testid="course-save">{t.save}</button></div>}
            <FormErrors errors={form.errors} className="sm:col-span-2" />
        </form>
    );
}

function Objectives({ course, objectives, t, canEdit }) {
    const form = useForm({ items: objectives.map((o) => ({ id: o.id, text: o.text })) });
    const submit = () => form.post(`/curriculum/courses/${course.id}/objectives`, { preserveScroll: true });

    return (
        <div data-testid="course-objectives">
            <p className="mb-3 text-sm text-gray-600">{t.objectives_intro}</p>
            {form.data.items.length === 0 && <p className="mb-3 rounded border bg-white p-3 text-sm text-gray-600">{t.objectives_none}</p>}
            <OrderedList items={form.data.items} onChange={(items) => form.setData('items', items)} blank={{ text: '' }} t={t} testid="objective" editable={canEdit}
                renderRow={(item, i, update) => <Field area label={`${i + 1}.`} value={item.text} onChange={(v) => update({ text: v })} maxLength={1000} disabled={!canEdit} testid={`objective-text-${i}`} />} />
            {canEdit && <button type="button" className="btn-primary mt-4 min-h-[2.75rem] w-full sm:w-auto" onClick={submit} disabled={form.processing} data-testid="objectives-save">{t.save}</button>}
            <FormErrors errors={form.errors} className="mt-2" />
        </div>
    );
}

function Subjects({ course, subjects, t, canEdit }) {
    const form = useForm({ code: '', name: '', credits: 15, semester: '', kind: 'core', elective_group: '' });
    const submit = (e) => {
        e.preventDefault();
        form.post(`/curriculum/courses/${course.id}/subjects`);
    };
    const groups = [];
    subjects.forEach((s) => {
        const key = s.semester ?? 0;
        let g = groups.find((x) => x.key === key);
        if (!g) groups.push((g = { key, rows: [] }));
        g.rows.push(s);
    });

    return (
        <div data-testid="course-subjects">
            <p className="mb-3 text-sm text-gray-600">{t.subjects_intro}</p>
            <a href={`/curriculum/courses/${course.id}/subjects/export`} className="btn-secondary mb-4 inline-flex min-h-[2.75rem] items-center text-sm" data-testid="export-subjects">{t.export_subjects}</a>
            {subjects.length === 0 && <p className="mb-4 rounded border bg-white p-3 text-sm text-gray-600" data-testid="subjects-none">{t.subjects_none}</p>}
            {groups.map((g) => (
                <section key={g.key} className="mb-4">
                    <h3 className="mb-2 font-semibold">{g.key ? fill(t.semester_n, { n: g.key }) : t.no_semester}</h3>
                    <table className="table-stack min-w-full rounded-lg border bg-white text-sm">
                        <thead className="bg-[#F3EBE0]"><tr><th className="px-3 py-2 text-start">{t.subject_code}</th><th className="px-3 py-2 text-start">{t.subject_name}</th><th className="px-3 py-2 text-end">{t.credits}</th><th className="px-3 py-2 text-start">{t.kind}</th></tr></thead>
                        <tbody>
                            {g.rows.map((s) => (
                                <tr key={s.id} className="border-t" data-testid={`subject-${s.id}`}>
                                    <td className="px-3 py-2" data-label={t.subject_code}><bdi dir="ltr">{s.code || '—'}</bdi></td>
                                    <td className="px-3 py-2" data-label={t.subject_name}><Link href={`/curriculum/subjects/${s.id}`} className="inline-flex min-h-[2.75rem] items-center font-medium text-blue-700 underline" dir="auto">{s.name}</Link></td>
                                    <td className="px-3 py-2 sm:text-end" data-label={t.credits}>{s.credits}</td>
                                    <td className="px-3 py-2" data-label={t.kind}>{s.kind === 'elective' ? `${t.kind_elective}${s.elective_group ? ` · ${s.elective_group}` : ''}` : t.kind_core}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </section>
            ))}
            {canEdit && (
                <form onSubmit={submit} className="grid gap-3 rounded-lg border bg-white p-4 sm:grid-cols-3" data-testid="new-subject">
                    <h3 className="text-lg font-semibold sm:col-span-3">{t.subject_new}</h3>
                    <div className="sm:col-span-2"><Field label={t.subject_name} value={form.data.name} onChange={(v) => form.setData('name', v)} required maxLength={200} testid="subject-name" /></div>
                    <Field label={t.subject_code} value={form.data.code} onChange={(v) => form.setData('code', v)} maxLength={20} hint={t.subject_code_hint} testid="subject-code" />
                    <Field label={t.credits} type="number" min={1} max={120} value={form.data.credits} onChange={(v) => form.setData('credits', v)} required testid="subject-credits" />
                    <Field label={t.semester} type="number" min={1} max={12} value={form.data.semester} onChange={(v) => form.setData('semester', v)} testid="subject-semester" />
                    <label className="block text-sm">
                        <span className="mb-1 block font-medium">{t.kind}</span>
                        <select className="form-input w-full" value={form.data.kind} onChange={(e) => form.setData('kind', e.target.value)} data-testid="subject-kind">
                            <option value="core">{t.kind_core}</option>
                            <option value="elective">{t.kind_elective}</option>
                        </select>
                    </label>
                    {form.data.kind === 'elective' && <Field label={t.elective_group} value={form.data.elective_group} onChange={(v) => form.setData('elective_group', v)} maxLength={60} />}
                    <div className="sm:col-span-3"><button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing} data-testid="subject-create">{t.create_subject}</button></div>
                    <FormErrors errors={form.errors} className="sm:col-span-3" />
                </form>
            )}
        </div>
    );
}

function Clauses({ course, clauses, t, canEdit }) {
    const form = useForm({ late: clauses.late ?? '', honesty: clauses.honesty ?? '', pass_rule: clauses.pass_rule ?? '' });
    const submit = (e) => {
        e.preventDefault();
        form.post(`/curriculum/courses/${course.id}/clauses`, { preserveScroll: true });
    };

    return (
        <form onSubmit={submit} className="space-y-3 rounded-lg border bg-white p-4" data-testid="course-clauses">
            <p className="text-sm text-gray-600">{t.clauses_intro}</p>
            <fieldset disabled={!canEdit} className="space-y-3">
                <Field area label={t.clause_pass_rule} hint={t.clause_pass_rule_hint} value={form.data.pass_rule} onChange={(v) => form.setData('pass_rule', v)} maxLength={3000} testid="clause-pass_rule" />
                <Field area label={t.clause_late} value={form.data.late} onChange={(v) => form.setData('late', v)} maxLength={3000} testid="clause-late" />
                <Field area label={t.clause_honesty} value={form.data.honesty} onChange={(v) => form.setData('honesty', v)} maxLength={3000} testid="clause-honesty" />
            </fieldset>
            {canEdit && <button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing} data-testid="clauses-save">{t.save}</button>}
            <FormErrors errors={form.errors} />
        </form>
    );
}

/** D3's own fields, Parts B–E (CURRICULUM_BUILD_SPEC §7), one section per part. */
function DocumentFields({ course, fields, parts, t, canEdit }) {
    const form = useForm({ ...fields });
    const key = (k) => `cdf_${k.replace('.', '_')}`;
    const submit = (e) => {
        e.preventDefault();
        form.transform((data) => {
            const out = {};
            Object.entries(data).forEach(([k, v]) => {
                if (k.includes('.')) {
                    const [col, part] = k.split('.');
                    out[col] = { ...(out[col] ?? {}), [part]: v };
                } else {
                    out[k] = v;
                }
            });
            return out;
        });
        form.post(`/curriculum/courses/${course.id}/document-fields`, { preserveScroll: true });
    };
    const field = (k, kind) => {
        if (kind === 'bool') {
            return (
                <label key={k} className="block text-sm">
                    <span className="mb-1 block font-medium">{t[key(k)]}</span>
                    <select className="form-input min-h-[2.75rem] w-full" value={form.data[k] === null || form.data[k] === undefined ? '' : form.data[k] ? '1' : '0'}
                        onChange={(e) => form.setData(k, e.target.value === '' ? null : e.target.value === '1')} data-testid={`cdf-${k}`}>
                        <option value="">—</option><option value="1">{t.yes_word}</option><option value="0">{t.no_word}</option>
                    </select>
                </label>
            );
        }
        if (kind === 'int') {
            return <Field key={k} label={t[key(k)]} type="number" min={0} max={100000} value={form.data[k] ?? ''} onChange={(v) => form.setData(k, v)} testid={`cdf-${k}`} />;
        }
        return <div key={k} className="sm:col-span-2"><Field area label={t[key(k)]} hint={kind === 'lines' ? t.cdf_lines_hint : undefined} value={form.data[k] ?? ''} onChange={(v) => form.setData(k, v)} maxLength={5000} testid={`cdf-${k}`} /></div>;
    };

    return (
        <form onSubmit={submit} className="space-y-4" data-testid="course-document-fields">
            <p className="text-sm text-gray-600">{t.cdf_intro}</p>
            <FormErrors errors={form.errors} />
            <fieldset disabled={!canEdit} className="space-y-4">
                {Object.entries(parts).map(([part, keys]) => (
                    <section key={part} className="grid gap-3 rounded-lg border bg-white p-4 sm:grid-cols-2" data-testid={`cdf-part-${part}`}>
                        <h2 className="text-lg font-semibold sm:col-span-2">{t[`cdf_part_${part}`]}</h2>
                        {Object.entries(keys).map(([k, kind]) => field(k, kind))}
                    </section>
                ))}
            </fieldset>
            {canEdit && <button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing} data-testid="cdf-save">{t.save}</button>}
        </form>
    );
}

function CourseChecks({ checks, t, setTab }) {
    const go = (f) => (f.subject_id ? `/curriculum/subjects/${f.subject_id}?tab=${f.tab}` : () => setTab(f.tab));

    return (
        <div data-testid="course-checks">
            <p className="mb-3 text-sm text-gray-600">{t.checks_course_intro}</p>
            <CheckList checks={checks} t={t} go={go} />
            {checks.subjects.length > 0 && (
                <>
                    <h2 className="mb-2 mt-6 text-lg font-semibold">{t.checks_subjects}</h2>
                    <table className="table-stack w-full text-sm">
                        <thead><tr><th className="text-start">{t.subject_name}</th><th>{t.col_errors}</th><th>{t.col_warnings}</th><th>{t.col_notes}</th></tr></thead>
                        <tbody>
                            {checks.subjects.map((s) => (
                                <tr key={s.id} className="border-t" data-testid={`subject-checks-${s.id}`} data-errors={s.counts.error}>
                                    <td data-label={t.subject_name}><Link href={`/curriculum/subjects/${s.id}?tab=checks`} className="inline-flex min-h-[2.75rem] items-center text-blue-700 underline" dir="auto">{s.code ? `${s.code} · ` : ''}{s.name}</Link></td>
                                    <td data-label={t.col_errors} className={s.counts.error ? 'font-semibold text-red-700' : ''}>{s.counts.error}</td>
                                    <td data-label={t.col_warnings}>{s.counts.warning}</td>
                                    <td data-label={t.col_notes}>{s.counts.note}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </>
            )}
        </div>
    );
}

/** S11: Part B of MQA's programme document — the fields the course record does not hold. Part A is the workspace's Institution page. */
const MQA_FIELDS = ['entry_language', 'standing_verification', 'standing_max_credits', 'outcomes', 'development', 'medium', 'elearning', 'elearning_quality', 'elearning_proof', 'outcomes_overlap'];

function MqaProgramme({ course, mqa, t, canEdit, setTab }) {
    const form = useForm({ fields: { ...mqa.fields } });

    return (
        <div data-testid="course-mqa">
            <p className="mb-3 text-sm text-gray-600">{t.mqa_intro}</p>
            <div className={`mb-4 rounded border p-3 text-sm ${mqa.missing.length ? 'border-amber-300 bg-amber-50' : 'bg-white'}`} data-testid="mqa-part-a" data-missing={mqa.missing.length}>
                <p>{mqa.missing.length ? fillPhrase(t.mqa_part_a_missing, { count: mqa.missing.length }) : t.mqa_part_a_done}</p>
                <Link href="/curriculum/institution" className="btn-secondary mt-2 inline-flex min-h-[2.75rem] items-center" data-testid="open-institution">{t.mqa_part_a_open}</Link>
            </div>
            <form onSubmit={(e) => { e.preventDefault(); form.post(`/curriculum/courses/${course.id}/mqa`, { preserveScroll: true }); }} className="grid gap-4 rounded-lg border bg-white p-4">
                <h2 className="text-lg font-semibold">{t.mqa_part_b}</h2>
                <FormErrors errors={form.errors} />
                {MQA_FIELDS.map((k) => (
                    <label key={k} className="block text-sm">
                        <span className="mb-1 block font-medium"><bdi dir="ltr">{mqa.numbers?.[k]}</bdi> {t[`mqa_b_${k}`]}</span>
                        {k === 'medium' || k === 'standing_max_credits' ? (
                            <input className="form-input min-h-[2.75rem] w-full" dir="auto" value={form.data.fields[k]} disabled={!canEdit} maxLength={8000} onChange={(e) => form.setData('fields', { ...form.data.fields, [k]: e.target.value })} data-testid={`mqa-b-${k}`} />
                        ) : (
                            <textarea className="form-input w-full" rows={4} dir="auto" value={form.data.fields[k]} disabled={!canEdit} maxLength={8000} onChange={(e) => form.setData('fields', { ...form.data.fields, [k]: e.target.value })} data-testid={`mqa-b-${k}`} />
                        )}
                        <span className="mt-1 block text-xs text-gray-600">{t[`mqa_b_${k}_hint`]}</span>
                    </label>
                ))}
                {canEdit && <button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing} data-testid="mqa-b-save">{t.save}</button>}
            </form>
            <p className="mt-4 text-sm text-gray-600">{t.mqa_from_record} <button type="button" className="inline-flex min-h-[2.75rem] items-center text-blue-700 underline" onClick={() => setTab('documents')}>{t.tab_documents}</button></p>
        </div>
    );
}

const COURSE_TABS = ['subjects', 'details', 'document', 'objectives', 'clauses', 'checks', 'documents', 'versions', 'reviews', 'import', 'assistant', 'mqa'];

export default function Course({ course, objectives = [], subjects = [], clauses = {}, checks, documents = [], document_fields: documentFields = {}, work, assistant = [], imports = [], billing, mqa = null, can_edit: canEdit, options, t = {} }) {
    const [tab, setTab] = useState(() => {
        const asked = typeof window === 'undefined' ? null : new URLSearchParams(window.location.search).get('tab');
        return COURSE_TABS.includes(asked) ? asked : 'subjects';
    });
    // The Import tab shows only while the assistant's import is offered, or once something was imported.
    const showImport = assistant.includes('import') || imports.length > 0;
    const errors = checks ? checks.counts.error + checks.subjects.reduce((n, s) => n + s.counts.error, 0) : 0;

    return (
        <AppShell title={course.title}>
            <p className="mb-3 text-sm text-gray-600">
                {course.qualification_type ? t[`qtype_${course.qualification_type}`] : ''}{course.mnqf_level ? ` · ${t.mnqf_level} ${course.mnqf_level}` : ''} · {t[`stage_${course.stage}`]}
            </p>
            <Link href="/curriculum/courses" className="btn-secondary mb-4 inline-flex min-h-[2.75rem] items-center text-sm">{t.all_courses}</Link>
            <Tabs label={course.title} current={tab} onChange={setTab} tabs={[['subjects', t.tab_subjects], ['details', t.tab_details], ['document', t.tab_course_document], ['objectives', t.tab_objectives], ['clauses', t.tab_clauses], ['checks', errors ? `${t.tab_checks} (${errors})` : t.tab_checks], ['documents', t.tab_documents], ['versions', t.tab_versions], ['reviews', work?.reviews?.some((r) => r.status === 'open') ? `${t.tab_reviews} (${work.reviews.filter((r) => r.status === 'open').length})` : t.tab_reviews], ...(showImport ? [['import', t.tab_import]] : []), ...(assistant.includes('consistency') ? [['assistant', t.tab_assistant]] : []), ...(mqa ? [['mqa', t.tab_mqa]] : [])]} />
            <section data-phone-main data-testid={`course-page-${tab}`}>
                {tab === 'subjects' && <Subjects course={course} subjects={subjects} t={t} canEdit={canEdit} />}
                {tab === 'details' && <Details course={course} options={options} t={t} canEdit={canEdit} />}
                {tab === 'objectives' && <Objectives course={course} objectives={objectives} t={t} canEdit={canEdit} />}
                {tab === 'checks' && checks && <CourseChecks checks={checks} t={t} setTab={setTab} />}
                {tab === 'mqa' && mqa && <MqaProgramme course={course} mqa={mqa} t={t} canEdit={canEdit} setTab={setTab} />}
                {tab === 'assistant' && assistant.includes('consistency') && <CourseAssist course={course} t={t} />}
                {tab === 'import' && showImport && <ImportPanel course={course} imports={imports} offered={assistant.includes('import')} t={t} canEdit={canEdit} />}
                {tab === 'versions' && work && <Versions course={course} work={work} t={t} canEdit={canEdit} />}
                {tab === 'reviews' && work && <Reviews course={course} subjects={subjects} work={work} t={t} canEdit={canEdit} />}
                {tab === 'document' && <DocumentFields course={course} fields={documentFields} parts={options.document_parts} t={t} canEdit={canEdit} />}
                {tab === 'documents' && (
                    <DocumentPanel url={`/curriculum/courses/${course.id}/documents`} documents={documents} errors={errors} canEdit={canEdit} onChecks={() => setTab('checks')} intro={t.documents_course_intro} t={t} testid="course-documents" final={billing?.final ?? true}
                        kinds={[{ type: 'D3', label: t.document_d3, formats: ['docx', 'pdf'] }, ...(mqa ? [{ type: 'D6', label: t.document_d6, about: t.document_d6_about, formats: ['docx', 'pdf'] }] : []), { type: 'ZIP', label: t.document_zip, about: t.document_zip_about, formats: ['zip'] }]} />
                )}
                {tab === 'clauses' && <Clauses course={course} clauses={clauses} t={t} canEdit={canEdit} />}
            </section>
        </AppShell>
    );
}
