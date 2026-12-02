<?php

namespace App\Domains\Curriculum\Support;

use Illuminate\Support\Arr;

/**
 * The course document's own fields (D3 Parts B, C, D and E,
 * CURRICULUM_BUILD_SPEC §7) beyond what the course's Details tab holds.
 * One list, read by the form's validation, the screen and the document.
 *
 * A key `column.part` is a part of a json column; a plain key is a column.
 * Kinds: `text`, `lines` (one item per line, kept as a list), `bool`
 * (yes, no, or not answered) and `int`.
 */
final class CourseDocumentFields
{
    /** @var array<string, array<string, string>> part => [key => kind] */
    public const PARTS = [
        'B' => [
            'replaces' => 'text',
            'students_transfer' => 'bool',
            'rationale' => 'text',
        ],
        'C' => [
            'demand.year1' => 'int',
            'demand.year2' => 'int',
            'demand.year3' => 'int',
            'demand.in_addition' => 'bool',
            'demand.research' => 'text',
            'demand.similar' => 'text',
            'demand.nature' => 'text',
        ],
        'D' => [
            'subject_relationships' => 'text',
            'based_on' => 'text',
            'advanced_standing.allowed' => 'bool',
            'advanced_standing.details' => 'text',
        ],
        'E' => [
            'benchmarks' => 'lines',
            'support' => 'text',
            'monitoring.plan' => 'text',
            'monitoring.feedback' => 'bool',
            'monitoring.review' => 'bool',
            'issues' => 'text',
            'staff' => 'text',
            'part_time_share' => 'text',
            'external.involvement' => 'text',
            'external.accreditation' => 'text',
            'consultation.text' => 'text',
            'confirmations.a' => 'bool',
            'confirmations.b' => 'bool',
            'confirmations.c' => 'bool',
            'confirmations.d' => 'bool',
            'confirmations.e' => 'bool',
            'confirmations.f' => 'bool',
            'confirmations.comments' => 'text',
        ],
    ];

    /**
     * The six confirmations of Part E, as printed. *Provisional wording*:
     * the owner's samples were not copied; check against one (STATUS §5vo).
     *
     * @var array<string, string>
     */
    public const CONFIRMATIONS = [
        'a' => 'The course is consistent with the faculty\'s academic plan.',
        'b' => 'The staff, library and facilities needed to run the course are available.',
        'c' => 'The course complies with the institution\'s academic regulations.',
        'd' => 'Departments the course affects have been consulted.',
        'e' => 'Every subject outline has been approved by the faculty curriculum committee.',
        'f' => 'The course meets the requirements of the Maldives Qualifications Authority.',
    ];

    /** @return array<string, string> key => kind, every part */
    public static function all(): array
    {
        return array_merge(...array_values(self::PARTS));
    }

    /** @return array<string, list<string>> validation rules keyed as the form sends them */
    public static function rules(): array
    {
        $rules = [];
        foreach (self::all() as $key => $kind) {
            $rules[$key] = match ($kind) {
                'bool' => ['nullable', 'boolean'],
                'int' => ['nullable', 'integer', 'min:0', 'max:100000'],
                default => ['nullable', 'string', 'max:5000'],
            };
        }

        return $rules;
    }

    /**
     * The columns to save, from the form's flat values.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function columns(array $data, array $current): array
    {
        $out = [];
        foreach (self::all() as $key => $kind) {
            // The form sends `demand[year1]`; validation hands it back nested.
            if (! Arr::has($data, $key)) {
                continue;
            }
            $value = Arr::get($data, $key);
            $value = match ($kind) {
                'bool' => $value === null || $value === '' ? null : (bool) $value,
                'int' => $value === null || $value === '' ? null : (int) $value,
                'lines' => array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $value) ?: []), fn ($l) => $l !== '')),
                default => $value === null ? null : trim((string) $value),
            };
            if (str_contains($key, '.')) {
                [$column, $part] = explode('.', $key, 2);
                $out[$column] ??= (array) ($current[$column] ?? []);
                $out[$column][$part] = $value;
            } else {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    /**
     * The form's flat values, from a course's columns.
     *
     * @param  array<string, mixed>  $course
     * @return array<string, mixed>
     */
    public static function values(array $course): array
    {
        $out = [];
        foreach (self::all() as $key => $kind) {
            $value = str_contains($key, '.') ? data_get((array) ($course[explode('.', $key)[0]] ?? []), explode('.', $key, 2)[1]) : ($course[$key] ?? null);
            $out[$key] = $kind === 'lines' ? implode("\n", (array) ($value ?? [])) : $value;
        }

        return $out;
    }
}
