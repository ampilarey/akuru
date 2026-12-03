import { Link, useForm } from '@inertiajs/react';
import AppShell from '../../Layouts/AppShell';
import FormErrors from '../../Components/FormErrors';

/**
 * Akuru Curriculum S11: Part A of MQA's programme document — the
 * institution's own sections, typed once for the workspace and printed in
 * every programme document it makes.
 */
export default function Institution({ groups = [], sections = {}, can_edit: canEdit, t = {} }) {
    const form = useForm({ sections: { ...sections } });
    const filled = Object.values(form.data.sections).filter((v) => String(v ?? '').trim() !== '').length;

    return (
        <AppShell title={t.mqa_institution_title}>
            <Link href="/curriculum/courses" className="btn-secondary mb-4 inline-flex min-h-[2.75rem] items-center text-sm">{t.all_courses}</Link>
            <section className="mb-4 rounded-lg border bg-white p-4 text-sm" data-phone-main data-testid="institution">
                <h2 className="mb-2 text-lg font-semibold">{t.mqa_institution_title}</h2>
                <p className="text-gray-700">{t.mqa_institution_intro}</p>
                <p className="mt-2 font-medium" data-testid="institution-count">{filled} / {Object.keys(sections).length}</p>
            </section>
            <form onSubmit={(e) => { e.preventDefault(); form.post('/curriculum/institution', { preserveScroll: true }); }} className="grid gap-6">
                <FormErrors errors={form.errors} />
                {groups.map((keys, i) => (
                    <fieldset key={i} className="grid gap-4 rounded-lg border bg-white p-4" data-testid={`institution-group-${i + 1}`}>
                        <legend className="px-1 text-base font-semibold">{`${i + 1}. ${t[`mqa_a_group_${i + 1}`]}`}</legend>
                        {keys.map(({ key: k, number }) => (
                            <label key={k} className="block text-sm">
                                <span className="mb-1 block font-medium"><bdi dir="ltr">{number}</bdi> {t[`mqa_a_${k}`]}</span>
                                <textarea className="form-input w-full" rows={4} dir="auto" value={form.data.sections[k]} disabled={!canEdit} maxLength={8000}
                                    onChange={(e) => form.setData('sections', { ...form.data.sections, [k]: e.target.value })} data-testid={`institution-${k}`} />
                            </label>
                        ))}
                    </fieldset>
                ))}
                {canEdit && <button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing} data-testid="institution-save">{t.save}</button>}
            </form>
        </AppShell>
    );
}
