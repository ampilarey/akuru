<?php

namespace App\Domains\Curriculum\Support;

/**
 * What the assistant must answer when it reads an old outline (S8): the
 * subject outline's fields (CURRICULUM_BUILD_SPEC §5), each with the passage
 * of the file it came from, so a person can check every value against the
 * original before accepting it. Numbers come back as text and are checked
 * when accepted.
 */
final class ImportSchema
{
    public const SUBJECT_FIELDS = ['code', 'name', 'name_alt', 'synopsis', 'credits', 'learning_hours', 'contact_hours', 'lecturer_requirement', 'year', 'semester'];

    public const INSTRUCTIONS = <<<'TXT'
You read one subject outline from a university course and copy its contents into fields, exactly as written.
Copy text in the language it is written in (Dhivehi, Arabic or English); never translate, summarise or improve it.
For every value give the passage of the outline it came from, copied word for word, short enough to find.
Leave a value null when the outline does not have it. Never invent a value, a number or a code.
Outcomes are the subject's expected learning outcomes; a week's lesson objectives are not outcomes.
Map an outcome to the descriptor domains only where the outline itself ticks or names them.
TXT;

    /** @return array<string, mixed> */
    public static function schema(): array
    {
        $text = ['type' => ['string', 'null']];
        $field = ['type' => 'object', 'additionalProperties' => false, 'required' => ['value', 'source'], 'properties' => ['value' => $text, 'source' => $text]];
        $list = ['type' => 'array', 'items' => ['type' => 'string']];
        $object = fn (array $properties) => ['type' => 'object', 'additionalProperties' => false, 'required' => array_keys($properties), 'properties' => $properties];

        return $object([
            'subject' => $object(array_fill_keys(self::SUBJECT_FIELDS, $field)),
            'outcomes' => ['type' => 'array', 'items' => $object([
                'text' => ['type' => 'string'],
                'domains' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => SubjectDomains::ALL]],
                'source' => $text,
            ])],
            'weeks' => ['type' => 'array', 'items' => $object([
                'number' => ['type' => 'integer'],
                'topic' => $text, 'pedagogy' => $text, 'credits' => $text, 'learning_hours' => $text, 'contact_hours' => $text,
                'subtopics' => $list, 'objectives' => $list,
                'readings' => ['type' => 'array', 'items' => $object(['text' => ['type' => 'string'], 'pages' => $text])],
                'source' => $text,
            ])],
            'assessments' => ['type' => 'array', 'items' => $object([
                'task' => ['type' => 'string'], 'type' => $text, 'length' => $text, 'weight' => $text, 'due' => $text,
                'aided' => ['type' => ['string', 'null'], 'enum' => ['aided', 'unaided', 'either', null]],
                'details' => $text, 'source' => $text,
            ])],
            'texts' => ['type' => 'array', 'items' => $object([
                'kind' => ['type' => 'string', 'enum' => ['core', 'supplementary']],
                'author' => $text, 'title' => ['type' => 'string'], 'year' => $text, 'publisher' => $text, 'source' => $text,
            ])],
        ]);
    }
}
