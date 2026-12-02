<?php

use App\Domains\Curriculum\Documents\Script;

/*
 * Akuru Curriculum S4: the closing punctuation of a paragraph stays with the
 * words it closes, whichever way the paragraph reads (CURRICULUM_BUILD_SPEC
 * §11, the gap S0 left).
 */
it('binds a right-to-left paragraph\'s closing full stop to its English ending', function () {
    expect(Script::settle('ތަޢާރަފު. The subject runs over fifteen weeks.', 'rtl'))->toEndWith("weeks.\u{200E}")
        ->and(Script::settle('Readings for week 1: المغني.', 'ltr'))->toEndWith("المغني.\u{200F}");
});

it('leaves a paragraph alone that ends in its own direction, or has nothing to close', function () {
    expect(Script::settle('ފިޤްހުގެ އުސޫލުތައް ބަޔާންކުރުން.', 'rtl'))->toBe('ފިޤްހުގެ އުސޫލުތައް ބަޔާންކުރުން.')
        ->and(Script::settle('Design a small study.', 'ltr'))->toBe('Design a small study.')
        ->and(Script::settle('ތަޢާރަފު SMP101', 'rtl'))->toBe('ތަޢާރަފު SMP101')
        ->and(Script::settle('', 'rtl'))->toBe('');
});
