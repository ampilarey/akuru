import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { fillPhrase } from './CheckList';

/**
 * Akuru Curriculum S4–S5: the documents a record makes. Each kind offers
 * its formats; while the checks show an error nothing is offered but the
 * way to the Checks tab. Below, what has been made, newest first.
 */
const FORMAT = { docx: 'Word', pdf: 'PDF', zip: 'ZIP' };

export default function DocumentPanel({ url, kinds, documents, errors, canEdit, onChecks, intro, t, testid = 'documents', final = true }) {
    const [busy, setBusy] = useState(null);
    const problem = usePage().props.errors?.document;
    const make = (type, format) => router.post(url, { type, format }, { preserveScroll: true, onStart: () => setBusy(`${type}-${format}`), onFinish: () => setBusy(null) });
    const label = (type) => kinds.find((k) => k.type === type)?.label ?? t[`document_${type.toLowerCase()}`] ?? type;

    return (
        <div data-testid={testid}>
            <p className="mb-3 text-sm text-gray-600">{intro}</p>
            {!final && <p className="mb-3 rounded border border-amber-300 bg-amber-50 p-3 text-sm" data-testid="documents-preview">{t.billing_preview_note} <a href="/curriculum/usage" className="text-blue-700 underline">{t.usage_title}</a></p>}
            {problem && <p className="mb-3 rounded border border-red-300 bg-red-50 p-3 text-sm" role="alert" data-testid="document-error">{problem}</p>}
            {errors > 0 ? (
                <div className="mb-6 rounded border border-red-300 bg-red-50 p-3 text-sm" data-testid="documents-blocked">
                    <p>{fillPhrase(t.document_blocked_short, { count: errors })}</p>
                    <button type="button" className="btn-secondary mt-2 min-h-[2.75rem]" onClick={onChecks}>{t.tab_checks}</button>
                </div>
            ) : (
                <ul className="mb-6 space-y-3">
                    {kinds.map((k) => ({ ...k, formats: k.formats.filter((f) => final || f === 'pdf') })).filter((k) => k.formats.length > 0).map((k) => (
                        <li key={k.type} className="rounded-lg border bg-white p-4" data-testid={`kind-${k.type}`}>
                            <h2 className="font-semibold">{k.label}</h2>
                            {k.about && <p className="mb-2 text-sm text-gray-600">{k.about}</p>}
                            {canEdit ? (
                                <div className="mt-2 flex flex-col gap-2 sm:flex-row">
                                    {k.formats.map((f, i) => (
                                        <button key={f} type="button" className={`${i === 0 ? 'btn-primary' : 'btn-secondary'} min-h-[2.75rem]`} disabled={busy !== null} onClick={() => make(k.type, f)} data-testid={`make-${k.type}-${f}`}>
                                            {t[`make_${f}`]}
                                        </button>
                                    ))}
                                </div>
                            ) : <p className="text-sm text-gray-600">{t.documents_read_only}</p>}
                        </li>
                    ))}
                </ul>
            )}
            <h2 className="mb-2 text-lg font-semibold">{t.documents_made}</h2>
            {documents.length === 0 ? <p className="rounded border bg-white p-3 text-sm text-gray-600" data-testid="documents-none">{t.documents_none}</p> : (
                <table className="table-stack w-full text-sm">
                    <thead><tr><th className="text-start">{t.col_document}</th><th className="text-start">{t.col_format}</th><th className="text-start">{t.col_made}</th><th /></tr></thead>
                    <tbody>
                        {documents.map((d) => (
                            <tr key={d.id} className="border-t" data-testid={`document-${d.id}`} data-type={d.type} data-format={d.format}>
                                <td data-label={t.col_document}>{label(d.type)}{d.preview ? ` · ${t.billing_preview}` : ''}</td>
                                <td data-label={t.col_format}>{FORMAT[d.format] ?? d.format} · <bdi dir="ltr">{Math.max(1, Math.round(d.size / 1024))} KB</bdi></td>
                                <td data-label={t.col_made}><bdi dir="ltr">{d.created_at}</bdi></td>
                                <td data-label={t.download}><a href={`/curriculum/documents/${d.id}`} className="btn-secondary inline-flex min-h-[2.75rem] items-center" data-testid={`document-download-${d.id}`}>{t.download}</a></td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
        </div>
    );
}
