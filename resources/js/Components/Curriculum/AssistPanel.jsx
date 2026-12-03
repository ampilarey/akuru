import { router, usePage } from '@inertiajs/react';
import axios from 'axios';
import { useEffect, useRef, useState } from 'react';

/**
 * Akuru Curriculum S9: the writing help — ask, wait for the answer, then
 * accept it (as corrected) or let it go. Rendered only when the office has
 * switched a feature on and saved a key; the answer never reaches the
 * record without the person's Accept.
 */
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

function useRun(t) {
    const [state, setState] = useState(null);
    const timer = useRef(null);
    useEffect(() => () => clearTimeout(timer.current), []);
    const poll = (id, meta) => {
        axios.get(`/curriculum/assist/runs/${id}`, { headers: { Accept: 'application/json' } }).then(({ data }) => {
            if (data.status === 'done' || data.status === 'failed') {
                setState({ ...meta, ...data });
            } else {
                timer.current = setTimeout(() => poll(id, meta), 2000);
            }
        }).catch(() => setState({ ...meta, status: 'failed', error: t.assistant_error_service }));
    };
    const ask = (url, body, meta) => {
        setState({ ...meta, status: 'waiting' });
        axios.post(url, body, { headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() } })
            .then(({ data }) => poll(data.run_id, meta))
            .catch((e) => setState({ ...meta, status: 'failed', error: Object.values(e.response?.data?.errors ?? {})[0]?.[0] ?? t.assistant_error_service }));
    };

    return [state, ask, () => setState(null)];
}

function Findings({ findings, keys, t }) {
    if (!findings?.length) return <p className="text-sm" data-testid="assist-no-findings">{t.assist_no_findings}</p>;
    return (
        <ul className="space-y-2" data-testid="assist-findings">
            {findings.map((f, i) => <li key={i} className="rounded border bg-amber-50 p-2 text-sm" dir="auto">{keys.map((k) => <p key={k}><span className="font-semibold">{t[`assist_finding_${k}`]}: </span>{f[k]}</p>)}</li>)}
        </ul>
    );
}

function Result({ state, subject, t, close }) {
    const final = usePage().props.billing?.final ?? true;
    const [text, setText] = useState(state.result?.text ?? '');
    const [items, setItems] = useState(state.result?.items ?? []);
    const [sections, setSections] = useState(state.result?.sections ?? []);
    if (state.status === 'waiting') return <p className="text-sm" data-testid="assist-waiting">{t.assist_waiting}</p>;
    if (state.status === 'failed') return <p className="rounded border border-red-300 bg-red-50 p-2 text-sm" role="alert" data-testid="assist-error">{state.error}</p>;
    const accept = (body) => router.post(`/curriculum/assist/runs/${state.id}/accept`, body, { preserveScroll: true, onSuccess: close });
    const buttons = (onAccept) => (
        <div className="mt-2 flex flex-col gap-2 sm:flex-row">
            <button type="button" className="btn-primary min-h-[2.75rem]" onClick={onAccept} data-testid="assist-accept">{t.assist_accept}</button>
            <button type="button" className="btn-secondary min-h-[2.75rem]" onClick={close} data-testid="assist-dismiss">{t.assist_dismiss}</button>
        </div>
    );
    if (state.feature === 'check') return <><Findings findings={state.result?.findings} keys={['where', 'problem', 'suggestion']} t={t} />{buttons(close)}</>;
    if (state.feature === 'consistency') return <><Findings findings={state.result?.findings} keys={['subjects', 'problem', 'suggestion']} t={t} />{buttons(close)}</>;
    if (state.feature === 'translate') {
        // S10: an unpaid course's documents are previews, and a preview is a PDF only.
        const make = (format) => router.post(`/curriculum/subjects/${subject.id}/reading-copy`, { format, sections: sections.map(({ heading, translation }) => ({ heading, translation })) }, { preserveScroll: true, onSuccess: close });
        return (
            <div className="space-y-3" data-testid="assist-translation">
                {sections.map((s, i) => (
                    <label key={i} className="block text-sm">
                        <span className="mb-1 block font-medium">{s.heading}</span>
                        <textarea className="form-input w-full" rows={4} dir="ltr" value={s.translation} onChange={(e) => setSections(sections.map((x, j) => (j === i ? { ...x, translation: e.target.value } : x)))} />
                    </label>
                ))}
                <div className="flex flex-col gap-2 sm:flex-row">
                    {final && <button type="button" className="btn-primary min-h-[2.75rem]" onClick={() => make('docx')} data-testid="assist-reading-docx">{t.assist_reading_copy_docx}</button>}
                    <button type="button" className={`${final ? 'btn-secondary' : 'btn-primary'} min-h-[2.75rem]`} onClick={() => make('pdf')} data-testid="assist-reading-pdf">{t.assist_reading_copy_pdf}</button>
                    <button type="button" className="btn-secondary min-h-[2.75rem]" onClick={close}>{t.assist_dismiss}</button>
                </div>
            </div>
        );
    }
    if (state.result?.items) {
        return (
            <div data-testid="assist-suggestion">
                <ol className="space-y-2">
                    {items.map((x, i) => <li key={i}><input className="form-input min-h-[2.75rem] w-full" dir="auto" value={x} aria-label={`${i + 1}`} onChange={(e) => setItems(items.map((y, j) => (j === i ? e.target.value : y)))} /></li>)}
                </ol>
                {buttons(() => accept({ items }))}
            </div>
        );
    }
    return (
        <div data-testid="assist-suggestion">
            <textarea className="form-input w-full" rows={5} dir="auto" value={text} onChange={(e) => setText(e.target.value)} data-testid="assist-text" />
            {buttons(() => accept({ text }))}
        </div>
    );
}

export function SubjectAssist({ subject, offered, hasOutcomes, t }) {
    const [state, ask, close] = useRun(t);
    const actions = [];
    ['synopsis', 'lecturer_requirement', 'outcomes'].forEach((field) => {
        if (offered.includes('draft') && !(field === 'outcomes' && hasOutcomes)) actions.push(['draft', field]);
        if (offered.includes('improve')) actions.push(['improve', field]);
    });
    if (offered.includes('check')) actions.push(['check', null]);
    if (offered.includes('translate')) actions.push(['translate', null]);

    return (
        <div data-assistant data-testid="subject-assist">
            <p className="mb-3 text-sm text-gray-600">{t.assist_intro}</p>
            <div className="mb-4 grid gap-2 sm:grid-cols-2">
                {actions.map(([feature, field]) => (
                    <button key={`${feature}-${field}`} type="button" className="btn-secondary min-h-[2.75rem]" disabled={state?.status === 'waiting'}
                        onClick={() => ask(`/curriculum/subjects/${subject.id}/assist`, { feature, field }, { feature, field })} data-testid={`assist-${feature}${field ? `-${field}` : ''}`}>
                        {field ? `${t[`assist_${feature}`]}: ${t[`assist_field_${field}`]}` : t[`assist_${feature}`]}
                    </button>
                ))}
            </div>
            {state && <section className="rounded-lg border bg-white p-4" data-testid="assist-result" data-status={state.status}><Result key={state.id ?? 'w'} state={state} subject={subject} t={t} close={close} /></section>}
        </div>
    );
}

export function CourseAssist({ course, t }) {
    const [state, ask, close] = useRun(t);

    return (
        <div data-assistant data-testid="course-assist">
            <p className="mb-3 text-sm text-gray-600">{t.assist_course_intro}</p>
            <button type="button" className="btn-secondary mb-4 min-h-[2.75rem]" disabled={state?.status === 'waiting'} onClick={() => ask(`/curriculum/courses/${course.id}/assist`, {}, { feature: 'consistency' })} data-testid="assist-consistency">{t.assist_consistency}</button>
            {state && <section className="rounded-lg border bg-white p-4" data-testid="assist-result" data-status={state.status}><Result key={state.id ?? 'w'} state={state} t={t} close={close} /></section>}
        </div>
    );
}
