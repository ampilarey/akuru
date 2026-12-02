<?php

namespace App\Domains\Curriculum\Services;

use App\Domains\Curriculum\Contracts\WritingAssistant;
use App\Domains\Curriculum\DTOs\AssistantAnswer;
use App\Domains\Curriculum\DTOs\AssistantRequest;

/**
 * A stand-in for the writing assistant, for walks on a local site only
 * (CURRICULUM_ASSISTANT_STAND_IN=1; the binding ignores it anywhere but
 * `local` and `testing`). It answers each request's schema with fixed,
 * synthetic content, so the screens can be walked end to end with no key
 * and no provider called.
 */
final class StandInAssistant implements WritingAssistant
{
    public function available(): bool
    {
        return true;
    }

    public function ask(AssistantRequest $request): AssistantAnswer
    {
        $props = array_keys($request->schema['properties'] ?? []);
        $data = match (true) {
            in_array('items', $props, true) => ['items' => ['ތަޙުޤީޤުގެ ބާވަތްތައް ވަކިވަކިން ބަޔާންކުރުން.', 'Evaluate evidence for a claim.', 'Design a small study.', 'Present findings to peers.']],
            in_array('text', $props, true) => ['text' => 'މި މާއްދާއިން ދަރިވަރުންނަށް ތަޙުޤީޤުގެ އުސޫލުތައް ދަސްވެގެން ދާނެއެވެ. (stand-in)'],
            in_array('sections', $props, true) => ['sections' => [['heading' => 'Synopsis', 'original' => '—', 'translation' => 'Students learn the principles of research. (stand-in)']]],
            in_array('subject', $props, true) => null,
            default => ['findings' => [['where' => 'Week 1', 'problem' => '"Understand" cannot be measured. (stand-in)', 'suggestion' => 'Explain the kinds of research.', 'subjects' => 'All subjects']]],
        };

        return $data === null
            ? AssistantAnswer::failed('stand-in', 'The stand-in does not read outlines.')
            : new AssistantAnswer(true, $data, null, 'stand-in', 100, 50);
    }
}
