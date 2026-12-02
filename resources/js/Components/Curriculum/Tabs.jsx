/**
 * Akuru Curriculum: one record's sections as a row of tabs, switched on the
 * page without a reload (CURRICULUM_BUILD_SPEC §11). Two to a row on a phone,
 * thumb-sized; the open one is filled in and marked for a screen reader.
 */
export default function Tabs({ tabs, current, onChange, label }) {
    return (
        <nav className="mb-4" aria-label={label} data-testid="curriculum-tabs">
            <ul className="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                {tabs.map(([key, text]) => (
                    <li key={key} className="min-w-0">
                        <button
                            type="button"
                            aria-current={key === current ? 'page' : undefined}
                            onClick={() => onChange(key)}
                            className={`flex min-h-[2.75rem] w-full items-center justify-center rounded-full border px-4 py-1 text-center text-sm ${key === current ? 'border-gray-900 bg-gray-900 text-white' : 'border-gray-300 bg-white text-gray-800'}`}
                            data-testid={`tab-${key}`}
                        >
                            {text}
                        </button>
                    </li>
                ))}
            </ul>
        </nav>
    );
}
