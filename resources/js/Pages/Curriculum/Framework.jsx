import { useForm } from '@inertiajs/react';
import AppShell from '../../Layouts/AppShell';
import FormErrors from '../../Components/FormErrors';
import { fillPhrase } from '../../Components/Curriculum/CheckList';

/**
 * Akuru Curriculum S3: the office's framework data for the checks
 * (CURRICULUM_BUILD_SPEC §9) — each qualification's fewest credits (K23)
 * and each level's default entry criteria. Saving makes a new version.
 */
export default function Framework({ current, versions = [], t = {} }) {
    const quals = current.data.qualifications;
    const levels = current.data.levels;
    const form = useForm({
        qualifications: Object.fromEntries(Object.entries(quals).map(([k, q]) => [k, { min_credits: q.min_credits }])),
        levels: Object.fromEntries(Object.entries(levels).map(([k, l]) => [k, { entry: l.entry ?? '' }])),
        note: '',
    });
    const save = (e) => {
        e.preventDefault();
        form.post('/admin/curriculum/framework', { preserveScroll: true, onSuccess: () => form.setData('note', '') });
    };

    return (
        <AppShell title={t.framework_title}>
            <p className="mb-3 text-sm text-gray-600">{t.framework_intro}</p>
            <div className="mb-4 flex flex-wrap gap-3 text-sm">
                <a href="/admin/curriculum" className="btn-secondary">{t.office_title}</a>
                <a href="/admin/curriculum/framework/export" className="btn-secondary" data-testid="export-csv">{t.export_csv}</a>
            </div>
            <form onSubmit={save} className="space-y-6" data-phone-main data-testid="framework">
                <p className="text-sm font-semibold" data-testid="framework-version" data-version={current.version}>{fillPhrase(t.framework_version, { version: current.version })}</p>
                <FormErrors errors={form.errors} />
                <section>
                    <h2 className="mb-2 text-lg font-semibold">{t.framework_qualifications}</h2>
                    <table className="table-stack w-full text-sm">
                        <thead><tr><th className="text-start">{t.qualification_type}</th><th>{t.col_level}</th><th>{t.col_min_credits}</th></tr></thead>
                        <tbody>
                            {Object.entries(quals).map(([key, q]) => (
                                <tr key={key} className="border-t" data-testid={`qual-${key}`}>
                                    <td data-label={t.qualification_type}>{t[`qtype_${key}`] ?? key}</td>
                                    <td data-label={t.col_level}>{q.level}</td>
                                    <td data-label={t.col_min_credits}>
                                        <input type="number" dir="ltr" min={1} max={1000} className="form-input min-h-[2.75rem] w-28" value={form.data.qualifications[key].min_credits} aria-label={`${t[`qtype_${key}`] ?? key} — ${t.col_min_credits}`}
                                            onChange={(e) => form.setData('qualifications', { ...form.data.qualifications, [key]: { min_credits: e.target.value } })} data-testid={`qual-min-${key}`} />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </section>
                <section>
                    <h2 className="mb-2 text-lg font-semibold">{t.framework_levels}</h2>
                    <ul className="space-y-3">
                        {Object.entries(levels).map(([key]) => (
                            <li key={key}>
                                <label className="block text-sm">
                                    <span className="mb-1 block font-medium">{fillPhrase(t.level_n, { n: key })} — {t.col_entry}</span>
                                    <textarea className="form-input w-full" rows={2} dir="auto" maxLength={1000} value={form.data.levels[key].entry}
                                        onChange={(e) => form.setData('levels', { ...form.data.levels, [key]: { entry: e.target.value } })} data-testid={`level-entry-${key}`} />
                                </label>
                            </li>
                        ))}
                    </ul>
                </section>
                <label className="block text-sm">
                    <span className="mb-1 block font-medium">{t.framework_note}</span>
                    <input className="form-input min-h-[2.75rem] w-full" dir="auto" maxLength={200} value={form.data.note} onChange={(e) => form.setData('note', e.target.value)} data-testid="framework-note" />
                </label>
                <button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing} data-testid="framework-save">{t.framework_save}</button>
            </form>
            <section className="mt-8">
                <h2 className="mb-2 text-lg font-semibold">{t.framework_versions}</h2>
                <table className="table-stack w-full text-sm">
                    <thead><tr><th className="text-start">{t.col_version}</th><th className="text-start">{t.framework_note}</th><th className="text-start">{t.col_when}</th></tr></thead>
                    <tbody>
                        {versions.map((v) => (
                            <tr key={v.version} className="border-t" data-testid={`framework-v-${v.version}`}>
                                <td data-label={t.col_version}>{v.version}{v.is_current ? ` · ${t.framework_current}` : ''}</td>
                                <td data-label={t.framework_note} dir="auto">{v.note}</td>
                                <td data-label={t.col_when}><bdi dir="ltr">{v.created_at}</bdi></td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </section>
        </AppShell>
    );
}
