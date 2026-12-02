import { Link, router, useForm } from '@inertiajs/react';
import AppShell from '../../Layouts/AppShell';
import FormErrors from '../../Components/FormErrors';

/**
 * Akuru Curriculum S1: a workspace's members. The list first on a phone, the
 * owner's form to add someone after it. Only the owner changes roles or
 * removes people; the owner's own row is never changed here.
 */
function AddMember({ roles, t }) {
    const form = useForm({ identifier: '', role: roles[0] });
    const submit = (e) => {
        e.preventDefault();
        form.post('/curriculum/members', { preserveScroll: true, onSuccess: () => form.reset('identifier') });
    };

    return (
        <form onSubmit={submit} className="grid gap-3 rounded-lg border bg-white p-4 sm:grid-cols-3" data-testid="add-member">
            <h2 className="text-lg font-semibold sm:col-span-3">{t.add_heading}</h2>
            <label className="text-sm sm:col-span-2">
                {t.identifier_label}
                <input className="form-input w-full" dir="ltr" value={form.data.identifier} onChange={(e) => form.setData('identifier', e.target.value)} required maxLength={190} data-testid="member-identifier" />
                <span className="mt-1 block text-xs text-gray-500">{t.identifier_hint}</span>
            </label>
            <label className="text-sm">
                {t.role_label}
                <select className="form-input w-full" value={form.data.role} onChange={(e) => form.setData('role', e.target.value)} data-testid="member-role">
                    {roles.map((r) => <option key={r} value={r}>{t[`role_${r}`]}</option>)}
                </select>
            </label>
            <div className="sm:col-span-3">
                <button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing} data-testid="member-add">{t.add_button}</button>
            </div>
            <FormErrors errors={form.errors} className="sm:col-span-3" />
        </form>
    );
}

export default function Members({ workspace, members = [], roles = [], t = {} }) {
    const manage = workspace.can_manage_members;
    const setRole = (m, role) => router.post(`/curriculum/members/${m.id}/role`, { role }, { preserveScroll: true });
    const remove = (m) => {
        if (window.confirm(t.remove_confirm)) router.post(`/curriculum/members/${m.id}/remove`, {}, { preserveScroll: true });
    };

    return (
        <AppShell title={`${t.members_title} · ${workspace.name}`}>
            <p className="mb-3 text-sm text-gray-600">{t.members_intro}</p>
            <div className="mb-4 flex flex-wrap gap-3 text-sm">
                <a href="/curriculum/members/export" className="btn-secondary" data-testid="export-csv">{t.export_csv}</a>
                <Link href="/curriculum" className="btn-secondary">{t.back_home}</Link>
            </div>
            <section className="mb-6" data-phone-main data-testid="members">
                <table className="table-stack min-w-full rounded-lg border bg-white text-sm">
                    <thead className="bg-[#F3EBE0]">
                        <tr>
                            <th className="px-3 py-2 text-start">{t.col_name}</th>
                            <th className="px-3 py-2 text-start">{t.col_contact}</th>
                            <th className="px-3 py-2 text-start">{t.col_role}</th>
                            <th className="px-3 py-2 text-start">{t.col_added}</th>
                            {manage && <th className="px-3 py-2" />}
                        </tr>
                    </thead>
                    <tbody>
                        {members.map((m) => (
                            <tr key={m.id} className="border-t" data-testid={`member-${m.id}`} data-role={m.role}>
                                <td className="px-3 py-2" data-label={t.col_name}><span dir="auto">{m.name}</span>{m.is_you && <span className="ms-1 text-gray-500">({t.you})</span>}</td>
                                <td className="px-3 py-2" data-label={t.col_contact}><bdi dir="ltr">{m.email || m.mobile || '—'}</bdi></td>
                                <td className="px-3 py-2" data-label={t.col_role}>
                                    {manage && m.role !== 'owner' ? (
                                        <select className="form-input min-h-[2.75rem]" aria-label={t.change_role} value={m.role} onChange={(e) => setRole(m, e.target.value)} data-testid={`member-role-${m.id}`}>
                                            {roles.map((r) => <option key={r} value={r}>{t[`role_${r}`]}</option>)}
                                        </select>
                                    ) : t[`role_${m.role}`]}
                                </td>
                                <td className="px-3 py-2" data-label={t.col_added}>{m.added_at}</td>
                                {manage && (
                                    <td className="table-actions px-3 py-2 text-end">
                                        {m.role !== 'owner' && <button type="button" className="btn-secondary min-h-[2.75rem]" onClick={() => remove(m)} data-testid={`member-remove-${m.id}`}>{t.remove}</button>}
                                    </td>
                                )}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </section>
            {manage && <AddMember roles={roles} t={t} />}
        </AppShell>
    );
}
