import { router, useForm } from '@inertiajs/react';
import AppShell from '../../Layouts/AppShell';
import FormErrors from '../../Components/FormErrors';

/**
 * Akuru Curriculum S1: Akuru's office over the curriculum workspaces. The
 * list first on a phone; the form to open one, naming its owner, after it.
 * The office sees each workspace's size, never its courses.
 */
function NewWorkspace({ t }) {
    const form = useForm({ name: '', owner: '' });
    const submit = (e) => {
        e.preventDefault();
        form.post('/admin/curriculum', { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <form onSubmit={submit} className="grid gap-3 rounded-lg border bg-white p-4 sm:grid-cols-2" data-testid="new-workspace">
            <h2 className="text-lg font-semibold sm:col-span-2">{t.office_new}</h2>
            <label className="text-sm">
                {t.office_name}
                <input className="form-input w-full" dir="auto" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required maxLength={160} data-testid="workspace-name" />
            </label>
            <label className="text-sm">
                {t.office_owner}
                <input className="form-input w-full" dir="ltr" value={form.data.owner} onChange={(e) => form.setData('owner', e.target.value)} required maxLength={190} data-testid="workspace-owner" />
                <span className="mt-1 block text-xs text-gray-500">{t.office_owner_hint}</span>
            </label>
            <div className="sm:col-span-2">
                <button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing} data-testid="workspace-create">{t.office_create}</button>
            </div>
            <FormErrors errors={form.errors} className="sm:col-span-2" />
        </form>
    );
}

export default function Office({ workspaces = [], t = {} }) {
    const setStatus = (w, status) => router.post(`/admin/curriculum/${w.id}/status`, { status }, { preserveScroll: true });

    return (
        <AppShell title={t.office_title}>
            <p className="mb-3 text-sm text-gray-600">{t.office_intro}</p>
            <div className="mb-4 flex flex-wrap gap-3 text-sm">
                <a href="/admin/curriculum/export" className="btn-secondary" data-testid="export-csv">{t.export_csv}</a>
                <a href="/admin/curriculum/framework" className="btn-secondary" data-testid="open-framework">{t.open_framework}</a>
                <a href="/admin/curriculum/billing" className="btn-secondary" data-testid="open-billing">{t.billing_office_title}</a>
            </div>
            <section className="mb-6" data-phone-main data-testid="workspaces">
                {workspaces.length === 0 ? (
                    <p className="rounded border bg-white p-3 text-sm text-gray-600" data-testid="workspaces-none">{t.office_none}</p>
                ) : (
                    <table className="table-stack min-w-full rounded-lg border bg-white text-sm">
                        <thead className="bg-[#F3EBE0]">
                            <tr>
                                <th className="px-3 py-2 text-start">{t.office_col_workspace}</th>
                                <th className="px-3 py-2 text-start">{t.office_col_owner}</th>
                                <th className="px-3 py-2 text-end">{t.office_col_members}</th>
                                <th className="px-3 py-2 text-start">{t.office_col_status}</th>
                                <th className="px-3 py-2 text-start">{t.office_col_created}</th>
                                <th className="px-3 py-2" />
                            </tr>
                        </thead>
                        <tbody>
                            {workspaces.map((w) => (
                                <tr key={w.id} className="border-t" data-testid={`workspace-${w.slug}`} data-status={w.status}>
                                    <td className="px-3 py-2 font-medium" data-label={t.office_col_workspace}><span dir="auto">{w.name}</span></td>
                                    <td className="px-3 py-2" data-label={t.office_col_owner}><span dir="auto">{w.owner}</span>{w.owner_contact && <bdi dir="ltr" className="block text-xs text-gray-500">{w.owner_contact}</bdi>}</td>
                                    <td className="px-3 py-2 sm:text-end" data-label={t.office_col_members}>{w.members}</td>
                                    <td className="px-3 py-2" data-label={t.office_col_status}>{t[`status_${w.status}`]}</td>
                                    <td className="px-3 py-2" data-label={t.office_col_created}>{w.created_at}</td>
                                    <td className="table-actions px-3 py-2 text-end">
                                        {w.status === 'active'
                                            ? <button type="button" className="btn-secondary min-h-[2.75rem]" onClick={() => setStatus(w, 'suspended')} data-testid={`workspace-suspend-${w.slug}`}>{t.suspend}</button>
                                            : <button type="button" className="btn-secondary min-h-[2.75rem]" onClick={() => setStatus(w, 'active')} data-testid={`workspace-resume-${w.slug}`}>{t.resume}</button>}
                                        <button type="button" className="btn-secondary mt-2 min-h-[2.75rem] sm:ms-2 sm:mt-0" data-paying={w.paying ? 'yes' : 'no'} onClick={() => router.post(`/admin/curriculum/${w.id}/billing`, { paying: !w.paying }, { preserveScroll: true })} data-testid={`workspace-paying-${w.slug}`}>
                                            {w.paying ? t.billing_make_exempt : t.billing_make_paying}
                                        </button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </section>
            <NewWorkspace t={t} />
        </AppShell>
    );
}
