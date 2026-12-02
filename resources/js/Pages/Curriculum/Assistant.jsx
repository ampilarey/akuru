import { router, useForm } from '@inertiajs/react';
import AppShell from '../../Layouts/AppShell';
import FormErrors from '../../Components/FormErrors';
import { fillPhrase } from '../../Components/Curriculum/CheckList';

/**
 * Akuru Curriculum S7: the office's writing-assistant screen — who answers,
 * its key (typed here, stored encrypted, shown as its last four characters
 * only), the switches as they stand, and the usage log.
 */
export default function Assistant({ provider, keys, on, features = [], models = {}, month, runs = [], t = {} }) {
    const form = useForm({ provider, claude_key: '', gemini_key: '' });
    const save = (e) => {
        e.preventDefault();
        form.post('/admin/curriculum/assistant', { preserveScroll: true, onSuccess: () => form.setData({ ...form.data, claude_key: '', gemini_key: '' }) });
    };

    return (
        <AppShell title={t.assistant_title}>
            <p className="mb-3 text-sm text-gray-600">{t.assistant_intro}</p>
            <div className="mb-4 flex flex-wrap gap-3 text-sm">
                <a href="/admin/curriculum" className="btn-secondary">{t.office_title}</a>
                <a href="/admin/settings/office/curriculum" className="btn-secondary" data-testid="open-assistant-settings">{t.assistant_open_settings}</a>
            </div>
            <form onSubmit={save} className="mb-6 grid gap-3 rounded-lg border bg-white p-4" data-phone-main data-testid="assistant-form">
                <FormErrors errors={form.errors} />
                <label className="block text-sm">
                    <span className="mb-1 block font-medium">{t.assistant_provider}</span>
                    <select className="form-input min-h-[2.75rem] w-full" value={form.data.provider} onChange={(e) => form.setData('provider', e.target.value)} data-testid="assistant-provider">
                        {['none', 'claude', 'gemini'].map((p) => <option key={p} value={p}>{t[`assistant_provider_${p}`]}</option>)}
                    </select>
                </label>
                {['claude', 'gemini'].map((p) => (
                    <div key={p} className="text-sm">
                        <label className="block">
                            <span className="mb-1 block font-medium">{t[`assistant_key_${p}`]}</span>
                            <input type="password" autoComplete="off" dir="ltr" className="form-input min-h-[2.75rem] w-full" value={form.data[`${p}_key`]} onChange={(e) => form.setData(`${p}_key`, e.target.value)} data-testid={`assistant-key-${p}`} />
                        </label>
                        <span className="mt-1 block text-xs text-gray-600" data-testid={`assistant-key-state-${p}`} data-saved={keys[p] ? 'yes' : 'no'}>
                            {keys[p] ? fillPhrase(t.assistant_key_saved, { last: keys[p] }) : t.assistant_key_none} {t.assistant_key_hint}
                        </span>
                        {keys[p] && (
                            <button type="button" className="btn-secondary mt-2 min-h-[2.75rem]" onClick={() => router.post('/admin/curriculum/assistant/forget', { provider: p }, { preserveScroll: true })} data-testid={`assistant-forget-${p}`}>{t.assistant_forget}</button>
                        )}
                    </div>
                ))}
                <button type="submit" className="btn-primary min-h-[2.75rem] w-full sm:w-auto" disabled={form.processing} data-testid="assistant-save">{t.assistant_save}</button>
            </form>
            <section className="mb-6 rounded-lg border bg-white p-4 text-sm" data-testid="assistant-state" data-on={on ? 'yes' : 'no'}>
                <h2 className="mb-2 text-lg font-semibold">{t.assistant_state}</h2>
                <p className="mb-2">{on ? t.assistant_state_on : t.assistant_state_off}</p>
                <ul className="space-y-1">
                    {features.map((f) => <li key={f.key} data-testid={`assistant-feature-${f.key}`} data-on={f.on ? 'yes' : 'no'}>{f.on ? '●' : '○'} {t[`assistant_feature_${f.key}`] ?? f.key}</li>)}
                </ul>
                <p className="mt-2 text-gray-600"><bdi dir="ltr">Claude: {models.claude} · Gemini: {models.gemini}</bdi></p>
            </section>
            <section>
                <h2 className="mb-2 text-lg font-semibold">{t.assistant_usage}</h2>
                <p className="mb-2 text-sm" data-testid="assistant-month">{fillPhrase(t.assistant_usage_month, { runs: month.runs, in: month.input_tokens, out: month.output_tokens })}</p>
                <a href="/admin/curriculum/assistant/export" className="btn-secondary mb-3 inline-flex min-h-[2.75rem] items-center text-sm" data-testid="export-csv">{t.export_csv}</a>
                {runs.length === 0 ? <p className="rounded border bg-white p-3 text-sm text-gray-600" data-testid="assistant-runs-none">{t.assistant_runs_none}</p> : (
                    <table className="table-stack w-full text-sm">
                        <thead><tr><th className="text-start">{t.col_when}</th><th className="text-start">{t.col_workspace}</th><th className="text-start">{t.assistant_feature}</th><th className="text-start">{t.col_tokens}</th><th className="text-start">{t.col_state}</th></tr></thead>
                        <tbody>
                            {runs.map((r) => (
                                <tr key={r.id} className="border-t" data-testid={`assistant-run-${r.id}`}>
                                    <td data-label={t.col_when}><bdi dir="ltr">{r.created_at}</bdi></td>
                                    <td data-label={t.col_workspace}>{r.workspace} · {r.by}</td>
                                    <td data-label={t.assistant_feature}>{r.feature} · {r.provider}</td>
                                    <td data-label={t.col_tokens}><bdi dir="ltr">{r.input_tokens} / {r.output_tokens}</bdi></td>
                                    <td data-label={t.col_state}>{r.status}{r.error ? ` — ${r.error}` : ''}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </section>
        </AppShell>
    );
}
