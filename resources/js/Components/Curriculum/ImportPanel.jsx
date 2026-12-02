import { Link, useForm } from '@inertiajs/react';
import FormErrors from '../FormErrors';

/**
 * Akuru Curriculum S8: a course's imports — the upload (only when the
 * office has switched the assistant's import on and saved a key) and every
 * file read so far, each opening its review.
 */
export default function ImportPanel({ course, imports, offered, t, canEdit }) {
    const form = useForm({ files: [], confirmed_own: false });
    const submit = (e) => {
        e.preventDefault();
        form.post(`/curriculum/courses/${course.id}/imports`, { forceFormData: true, preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <div data-testid="course-import">
            <p className="mb-3 text-sm text-gray-600">{t.import_intro}</p>
            {offered && canEdit && (
                <form onSubmit={submit} className="mb-6 grid gap-3 rounded-lg border bg-white p-4" data-testid="import-upload">
                    <FormErrors errors={form.errors} />
                    <label className="block text-sm">
                        <span className="mb-1 block font-medium">{t.import_files}</span>
                        <input type="file" multiple accept=".docx,.pdf" className="form-input min-h-[2.75rem] w-full" onChange={(e) => form.setData('files', Array.from(e.target.files))} data-testid="import-files" />
                    </label>
                    <label className="flex min-h-[2.75rem] items-center gap-2 text-sm">
                        <input type="checkbox" checked={form.data.confirmed_own} onChange={(e) => form.setData('confirmed_own', e.target.checked)} data-testid="import-confirm" />
                        <span>{t.import_confirm}</span>
                    </label>
                    <button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing || form.data.files.length === 0} data-testid="import-submit">{t.import_upload}</button>
                </form>
            )}
            {imports.length === 0 ? <p className="rounded border bg-white p-3 text-sm text-gray-600" data-testid="imports-none">{t.imports_none}</p> : (
                <table className="table-stack w-full text-sm">
                    <thead><tr><th className="text-start">{t.import_files}</th><th className="text-start">{t.col_state}</th><th /></tr></thead>
                    <tbody>
                        {imports.map((i) => (
                            <tr key={i.id} className="border-t" data-testid={`import-${i.id}`} data-status={i.status}>
                                <td data-label={t.import_files} dir="auto">{i.name}</td>
                                <td data-label={t.col_state}>{t[`import_status_${i.status}`]}{i.error ? ` — ${i.error}` : ''}</td>
                                <td data-label={t.import_review}>
                                    {i.status === 'saved' && i.subject_id
                                        ? <Link href={`/curriculum/subjects/${i.subject_id}`} className="btn-secondary inline-flex min-h-[2.75rem] items-center">{t.import_open_subject}</Link>
                                        : <Link href={`/curriculum/imports/${i.id}`} className="btn-secondary inline-flex min-h-[2.75rem] items-center" data-testid={`import-open-${i.id}`}>{t.import_review}</Link>}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
        </div>
    );
}
