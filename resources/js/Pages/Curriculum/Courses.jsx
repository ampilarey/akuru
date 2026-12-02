import { Link, useForm } from '@inertiajs/react';
import AppShell from '../../Layouts/AppShell';
import FormErrors from '../../Components/FormErrors';
import { Field } from '../../Components/Curriculum/OrderedList';

/**
 * Akuru Curriculum S2: the workspace's courses. The list first on a phone;
 * an owner's or editor's form to make one after it.
 */
function NewCourse({ options, t }) {
    const form = useForm({ title: '', short_name: '', faculty: '', mnqf_level: '', qualification_type: '' });
    const submit = (e) => {
        e.preventDefault();
        form.post('/curriculum/courses');
    };

    return (
        <form onSubmit={submit} className="grid gap-3 rounded-lg border bg-white p-4 sm:grid-cols-2" data-testid="new-course">
            <h2 className="text-lg font-semibold sm:col-span-2">{t.course_new}</h2>
            <div className="sm:col-span-2"><Field label={t.course_title_label} value={form.data.title} onChange={(v) => form.setData('title', v)} required maxLength={200} testid="course-title" /></div>
            <Field label={t.short_name} value={form.data.short_name} onChange={(v) => form.setData('short_name', v)} maxLength={40} testid="course-short" />
            <Field label={t.faculty} value={form.data.faculty} onChange={(v) => form.setData('faculty', v)} maxLength={160} testid="course-faculty" />
            <label className="block text-sm">
                <span className="mb-1 block font-medium">{t.qualification_type}</span>
                <select className="form-input w-full" value={form.data.qualification_type} onChange={(e) => form.setData('qualification_type', e.target.value)} data-testid="course-qualification">
                    <option value="">—</option>
                    {options.qualification_types.map((q) => <option key={q} value={q}>{t[`qtype_${q}`]}</option>)}
                </select>
            </label>
            <Field label={t.mnqf_level} type="number" min={1} max={10} value={form.data.mnqf_level} onChange={(v) => form.setData('mnqf_level', v)} testid="course-level" />
            <div className="sm:col-span-2">
                <button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing} data-testid="course-create">{t.create_course}</button>
            </div>
            <FormErrors errors={form.errors} className="sm:col-span-2" />
        </form>
    );
}

export default function Courses({ courses = [], can_edit: canEdit, options, t = {} }) {
    return (
        <AppShell title={t.courses_title}>
            <p className="mb-3 text-sm text-gray-600">{t.courses_intro}</p>
            <div className="mb-4 flex flex-wrap gap-3 text-sm">
                <a href="/curriculum/courses/export" className="btn-secondary" data-testid="export-csv">{t.export_csv}</a>
                <Link href="/curriculum" className="btn-secondary">{t.back_home}</Link>
            </div>
            <section className="mb-6" data-phone-main data-testid="courses">
                {courses.length === 0 ? <p className="rounded border bg-white p-3 text-sm text-gray-600" data-testid="courses-none">{t.courses_none_yet}</p> : (
                    <table className="table-stack min-w-full rounded-lg border bg-white text-sm">
                        <thead className="bg-[#F3EBE0]">
                            <tr>
                                <th className="px-3 py-2 text-start">{t.col_course}</th>
                                <th className="px-3 py-2 text-start">{t.col_level}</th>
                                <th className="px-3 py-2 text-end">{t.col_subjects}</th>
                                <th className="px-3 py-2 text-start">{t.col_stage}</th>
                                <th className="px-3 py-2 text-start">{t.col_updated}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {courses.map((c) => (
                                <tr key={c.id} className="border-t" data-testid={`course-${c.id}`}>
                                    <td className="px-3 py-2" data-label={t.col_course}>
                                        <Link href={`/curriculum/courses/${c.id}`} className="inline-flex min-h-[2.75rem] items-center font-medium text-blue-700 underline" dir="auto">{c.title}{c.short_name ? ` (${c.short_name})` : ''}</Link>
                                    </td>
                                    <td className="px-3 py-2" data-label={t.col_level}>{c.qualification_type ? t[`qtype_${c.qualification_type}`] : '—'}{c.mnqf_level ? ` · ${c.mnqf_level}` : ''}</td>
                                    <td className="px-3 py-2 sm:text-end" data-label={t.col_subjects}>{c.subjects}</td>
                                    <td className="px-3 py-2" data-label={t.col_stage}>{t[`stage_${c.stage}`]}</td>
                                    <td className="px-3 py-2" data-label={t.col_updated}>{c.updated_at}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </section>
            {canEdit && <NewCourse options={options} t={t} />}
        </AppShell>
    );
}
