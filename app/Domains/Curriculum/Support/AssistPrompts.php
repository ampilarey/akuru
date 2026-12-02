<?php

namespace App\Domains\Curriculum\Support;

use App\Domains\Curriculum\DTOs\AssistantRequest;

/**
 * The writing help of CURRICULUM_BUILD_SPEC §12 S9, as assistant requests:
 * draft a field, improve its wording, check outcomes and lesson objectives,
 * translate a subject's Dhivehi and Arabic sections for the reading copy
 * (D5), and look for inconsistency across a course. Each returns a
 * suggestion; none of them writes to the record — a person accepts it.
 */
final class AssistPrompts
{
    /** Fields that can be drafted or improved, and the shape of each one's answer. */
    public const FIELDS = ['synopsis' => 'text', 'lecturer_requirement' => 'text', 'outcomes' => 'list'];

    private const HOUSE = 'You help a university lecturer in the Maldives write a subject outline for the Committee on Courses and the Maldives Qualifications Authority. '
        .'Write in the language the field is already written in (Dhivehi, Arabic or English); if it is empty, use the language of the subject\'s name. '
        .'Keep the outline\'s own facts; never invent references, page numbers or numbers.';

    /** @param array<string, mixed> $record the subject as its screen presents it, with the course's level */
    public static function subject(string $feature, ?string $field, array $record, ?int $level): AssistantRequest
    {
        $context = self::context($record, $level);

        return match ($feature) {
            'draft' => self::field($feature, $field, $context,
                'Draft the subject\'s '.self::fieldName($field).' from what the outline already holds. Outcomes, if asked for, are four to eight, each one measurable behaviour beginning with a Bloom\'s verb suited to the level.'),
            'improve' => self::field($feature, $field, $context,
                'Improve the wording of the subject\'s '.self::fieldName($field).': clearer, shorter, correct, in the same language, with the same meaning. Outcomes stay as many as they are, each measurable behaviour beginning with a Bloom\'s verb suited to the level.'),
            'check' => new AssistantRequest('check', self::HOUSE."\n".'Check the outcomes and every week\'s lesson objectives: is each behavioural and measurable, does it begin with a Bloom\'s verb suited to MNQF level '.($level ?? 'unknown').', and is any content in the wrong field (for example a reading in a topic). Report only real problems, each with where it is, what is wrong, and a suggested rewrite.',
                $context, self::findings(['where', 'problem', 'suggestion'])),
            'translate' => new AssistantRequest('translate', self::HOUSE."\n".'Translate into English every section of this outline written in Dhivehi or Arabic, for an English reading copy. Keep the section\'s heading in English; translate faithfully, without improving it. Skip sections already in English.',
                $context, self::object(['sections' => ['type' => 'array', 'items' => self::object(['heading' => ['type' => 'string'], 'original' => ['type' => 'string'], 'translation' => ['type' => 'string']])]])),
            default => throw new \InvalidArgumentException('Not a subject feature: '.$feature),
        };
    }

    /** @param list<array<string, mixed>> $subjects every subject of the course, as presented */
    public static function consistency(array $course, array $subjects): AssistantRequest
    {
        $input = 'Course: '.$course['title']."\nObjectives:\n".implode("\n", array_map(fn ($o) => '- '.$o['text'], $course['objectives']))."\n\n";
        foreach ($subjects as $s) {
            $input .= '== '.trim(($s['subject']['code'] ?? '').' '.$s['subject']['name'])."\nSynopsis: ".($s['subject']['synopsis'] ?? '')."\nOutcomes:\n"
                .implode("\n", array_map(fn ($o) => $o['number'].'. '.$o['text'], $s['outcomes']))."\nCredits: ".$s['subject']['credits']."\n\n";
        }

        return new AssistantRequest('consistency', self::HOUSE."\n".'Read every subject of this course together. Point out where they disagree or overlap: the same outcome in two subjects, a subject that does not serve the course objectives, terms used differently, a level that jumps. Report only real problems, each naming the subjects, what is wrong and a suggestion.',
            $input, self::findings(['subjects', 'problem', 'suggestion']));
    }

    private static function field(string $feature, ?string $field, string $context, string $task): AssistantRequest
    {
        if (! array_key_exists((string) $field, self::FIELDS)) {
            throw new \InvalidArgumentException('Not a field the assistant drafts: '.$field);
        }
        $schema = self::FIELDS[$field] === 'list'
            ? self::object(['items' => ['type' => 'array', 'items' => ['type' => 'string']]])
            : self::object(['text' => ['type' => 'string']]);

        return new AssistantRequest($feature, self::HOUSE."\n".$task, $context, $schema);
    }

    /** The subject as text: what the assistant reads. */
    private static function context(array $record, ?int $level): string
    {
        $s = $record['subject'];
        $lines = [
            'MNQF level: '.($level ?? 'unknown'),
            'Subject: '.trim(($s['code'] ?? '').' '.$s['name']).(filled($s['name_alt'] ?? null) ? ' ('.$s['name_alt'].')' : ''),
            'Credits: '.$s['credits'].'; learning hours: '.$s['learning_hours'],
            'Synopsis: '.($s['synopsis'] ?? ''),
            'Lecturer requirement: '.($s['lecturer_requirement'] ?? ''),
            'Outcomes:',
            ...array_map(fn ($o) => $o['number'].'. '.$o['text'], $record['outcomes']),
            'Weeks:',
        ];
        foreach ($record['weeks'] as $w) {
            if (blank($w['topic']) && $w['subtopics'] === [] && $w['objectives'] === []) {
                continue;
            }
            $lines[] = 'Week '.$w['number'].': '.($w['topic'] ?? '');
            foreach ($w['subtopics'] as $t) {
                $lines[] = '  subtopic: '.$t;
            }
            foreach ($w['objectives'] as $o) {
                $lines[] = '  lesson objective: '.$o;
            }
        }
        foreach ($record['assessments'] as $a) {
            $lines[] = 'Assessment: '.$a['task'].' — '.($a['details'] ?? '');
        }

        return implode("\n", $lines);
    }

    /** @param list<string> $keys */
    private static function findings(array $keys): array
    {
        return self::object(['findings' => ['type' => 'array', 'items' => self::object(array_fill_keys($keys, ['type' => 'string']))]]);
    }

    private static function object(array $properties): array
    {
        return ['type' => 'object', 'additionalProperties' => false, 'required' => array_keys($properties), 'properties' => $properties];
    }

    private static function fieldName(?string $field): string
    {
        return match ($field) {
            'synopsis' => 'synopsis (one paragraph describing what the subject covers)',
            'lecturer_requirement' => 'minimum qualification and experience required of its lecturers',
            'outcomes' => 'expected learning outcomes',
            default => (string) $field,
        };
    }
}
