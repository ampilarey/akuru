import { useState } from 'react';

/**
 * Akuru Curriculum S3: the checks of CURRICULUM_BUILD_SPEC §9 as a list —
 * errors first — each with a button that opens the tab its field lives on
 * (or, for a finding that lives elsewhere, a link there).
 */
const tone = { error: 'border-red-300 bg-red-50', warning: 'border-amber-300 bg-amber-50', note: 'border-gray-200 bg-white' };
export const fillPhrase = (s, vars) => Object.entries(vars).reduce((out, [k, v]) => out.split(`:${k}`).join(String(v ?? '')), s || '');

export function CheckCounts({ counts, t }) {
    return <p className="text-sm font-semibold" data-testid="check-counts" data-errors={counts.error}>{fillPhrase(t.checks_counts, { errors: counts.error, warnings: counts.warning, notes: counts.note })}</p>;
}

/** A check that fires once a week shows three, then a button for the rest. */
const FOLD = 3;

export default function CheckList({ checks, t, go }) {
    const [open, setOpen] = useState({});
    const seen = {};
    const shown = [];
    const hidden = {};
    checks.findings.forEach((f) => {
        seen[f.id] = (seen[f.id] ?? 0) + 1;
        if (seen[f.id] <= FOLD || open[f.id]) {
            shown.push(f);
        } else {
            hidden[f.id] = (hidden[f.id] ?? 0) + 1;
        }
        if (seen[f.id] === FOLD + 1 && !open[f.id]) shown.push({ more: f.id });
    });

    return (
        <div data-testid="check-list">
            <CheckCounts counts={checks.counts} t={t} />
            {checks.findings.length === 0 ? <p className="mt-3 rounded border bg-white p-3 text-sm" data-testid="checks-none">{t.checks_none}</p> : (
                <ul className="mt-3 space-y-2">
                    {shown.map((f, i) => {
                        if (f.more) {
                            return (
                                <li key={`more-${f.more}`}>
                                    <button type="button" className="btn-secondary min-h-[2.75rem] w-full" onClick={() => setOpen({ ...open, [f.more]: true })} data-testid={`check-more-${f.more}`}>
                                        {fillPhrase(t.checks_show_more, { count: hidden[f.more], id: f.more })}
                                    </button>
                                </li>
                            );
                        }
                        const target = go(f);
                        return (
                            <li key={i} className={`rounded-lg border p-3 text-sm ${tone[f.severity]}`} data-testid={`check-${f.id}`} data-severity={f.severity}>
                                <p className="mb-1 text-xs font-semibold uppercase text-gray-600"><bdi dir="ltr">{f.id}</bdi> · {t[`sev_${f.severity}`]}</p>
                                <p dir="auto">{f.message}</p>
                                {target && (typeof target === 'string'
                                    ? <a href={target} className="btn-secondary mt-2 inline-flex min-h-[2.75rem] items-center">{t.go_to_field}</a>
                                    : <button type="button" className="btn-secondary mt-2 min-h-[2.75rem]" onClick={target}>{t.go_to_field}</button>)}
                            </li>
                        );
                    })}
                </ul>
            )}
        </div>
    );
}
