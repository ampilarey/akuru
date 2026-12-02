import { Link, useForm } from '@inertiajs/react';
import AppShell from '../../Layouts/AppShell';
import FormErrors from '../../Components/FormErrors';
import { fillPhrase } from '../../Components/Curriculum/CheckList';

/**
 * Akuru Curriculum S3: the workspace's limits for the checks
 * (CURRICULUM_BUILD_SPEC §9 ⚙), and whether subjects show the MQA fields.
 * Every member reads them; only the owner can change them.
 */
export default function Limits({ limits, defaults, ranges, mqa, can_edit: canEdit, t = {} }) {
    const form = useForm({ ...limits, mqa });
    const save = (e) => {
        e.preventDefault();
        form.post('/curriculum/limits', { preserveScroll: true });
    };
    const shown = (v) => (typeof v === 'boolean' ? (v ? t.yes_word : t.no_word) : v);

    return (
        <AppShell title={t.limits_title}>
            <p className="mb-3 text-sm text-gray-600">{t.limits_intro}</p>
            <Link href="/curriculum" className="btn-secondary mb-4 inline-flex min-h-[2.75rem] items-center text-sm">{t.home_title ?? t.limits_title}</Link>
            <form onSubmit={save} className="grid gap-3 rounded-lg border bg-white p-4 sm:grid-cols-2" data-phone-main data-testid="limits">
                <FormErrors errors={form.errors} />
                {Object.keys(defaults).map((key) => (typeof defaults[key] === 'boolean' ? (
                    <label key={key} className="flex min-h-[2.75rem] items-center gap-2 text-sm sm:col-span-2">
                        <input type="checkbox" checked={!!form.data[key]} disabled={!canEdit} onChange={(e) => form.setData(key, e.target.checked)} data-testid={`limit-${key}`} />
                        <span>{t[`limit_${key}`]} <span className="text-xs text-gray-500">({fillPhrase(t.limit_default, { value: shown(defaults[key]) })})</span></span>
                    </label>
                ) : (
                    <label key={key} className="block text-sm">
                        <span className="mb-1 block font-medium">{t[`limit_${key}`]}</span>
                        <input type="number" dir="ltr" className="form-input min-h-[2.75rem] w-full" min={ranges[key][0]} max={ranges[key][1]} value={form.data[key]} disabled={!canEdit} onChange={(e) => form.setData(key, e.target.value)} data-testid={`limit-${key}`} />
                        <span className="mt-1 block text-xs text-gray-500">{fillPhrase(t.limit_default, { value: defaults[key] })}</span>
                    </label>
                )))}
                <label className="flex min-h-[2.75rem] items-center gap-2 text-sm sm:col-span-2">
                    <input type="checkbox" checked={!!form.data.mqa} disabled={!canEdit} onChange={(e) => form.setData('mqa', e.target.checked)} data-testid="limit-mqa" />
                    <span>{t.limit_mqa}</span>
                </label>
                {mqa && <Link href="/curriculum/institution" className="btn-secondary inline-flex min-h-[2.75rem] items-center text-sm sm:col-span-2 sm:justify-self-start" data-testid="open-institution">{t.mqa_institution_title}</Link>}
                <div className="sm:col-span-2">
                    {canEdit
                        ? <button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing} data-testid="limits-save">{t.save}</button>
                        : <p className="text-sm text-gray-600" data-testid="limits-read-only">{t.limits_owner_only}</p>}
                </div>
            </form>
        </AppShell>
    );
}
