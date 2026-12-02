/**
 * Akuru Curriculum: an ordered list to edit in place — outcomes, objectives,
 * assessment tasks, texts. Each row is drawn by the page; this adds, moves
 * and removes rows. Rows keep their `id`, so what cites them survives a save.
 */
export default function OrderedList({ items, onChange, blank, renderRow, t, testid, editable = true }) {
    const update = (i, patch) => onChange(items.map((item, j) => (j === i ? { ...item, ...patch } : item)));
    const move = (i, by) => {
        const next = [...items];
        const [row] = next.splice(i, 1);
        next.splice(i + by, 0, row);
        onChange(next);
    };

    return (
        <div data-testid={testid}>
            <ol className="space-y-3">
                {items.map((item, i) => (
                    <li key={item.id ?? `new-${i}`} className="rounded-lg border bg-white p-3" data-testid={`${testid}-row-${i}`}>
                        {renderRow(item, i, (patch) => update(i, patch))}
                        {editable && (
                            <div className="mt-2 flex flex-wrap gap-2">
                                <button type="button" className="btn-secondary min-h-[2.75rem]" disabled={i === 0} onClick={() => move(i, -1)}>{t.move_up}</button>
                                <button type="button" className="btn-secondary min-h-[2.75rem]" disabled={i === items.length - 1} onClick={() => move(i, 1)}>{t.move_down}</button>
                                <button type="button" className="btn-secondary min-h-[2.75rem]" onClick={() => onChange(items.filter((_, j) => j !== i))} data-testid={`${testid}-delete-${i}`}>{t.delete_item}</button>
                            </div>
                        )}
                    </li>
                ))}
            </ol>
            {editable && (
                <button type="button" className="btn-secondary mt-3 min-h-[2.75rem]" onClick={() => onChange([...items, { ...blank }])} data-testid={`${testid}-add`}>{t.add_line}</button>
            )}
        </div>
    );
}

/** A set of choices shown as checkboxes, thumb-sized. */
export function Checks({ options, value = [], onChange, label, testid, disabled = false }) {
    const toggle = (key) => onChange(value.includes(key) ? value.filter((k) => k !== key) : [...value, key]);

    return (
        <fieldset className="text-sm" data-testid={testid}>
            {label && <legend className="mb-1 font-medium">{label}</legend>}
            <div className="flex flex-wrap gap-2">
                {options.map(([key, text]) => (
                    <label key={key} className={`flex min-h-[2.75rem] items-center gap-2 rounded border px-3 ${value.includes(key) ? 'border-gray-900 bg-gray-50' : 'bg-white'}`}>
                        <input type="checkbox" checked={value.includes(key)} disabled={disabled} onChange={() => toggle(key)} data-testid={`${testid}-${key}`} />
                        <span dir="auto">{text}</span>
                    </label>
                ))}
            </div>
        </fieldset>
    );
}

/** A labelled text field; `area` for a paragraph. Direction follows what is typed. */
export function Field({ label, value, onChange, area = false, hint, type = 'text', testid, ...rest }) {
    const Tag = area ? 'textarea' : 'input';

    return (
        <label className="block text-sm">
            <span className="mb-1 block font-medium">{label}</span>
            <Tag className="form-input w-full" dir={type === 'text' || area ? 'auto' : 'ltr'} type={area ? undefined : type} rows={area ? 3 : undefined} value={value ?? ''} onChange={(e) => onChange(e.target.value)} data-testid={testid} {...rest} />
            {hint && <span className="mt-1 block text-xs text-gray-500">{hint}</span>}
        </label>
    );
}
