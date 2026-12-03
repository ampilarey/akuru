<?php

namespace App\Domains\Curriculum\Documents;

/**
 * A document made before its course is paid for (S10): the same document,
 * marked as a preview at its head, at its end, and — in the PDF, the only
 * form a preview takes — across every page, so it cannot pass as the final
 * one.
 */
final class Preview
{
    public const MARK = 'PREVIEW — not for submission';

    public static function stamp(Tree $tree): Tree
    {
        $sections = $tree->sections;
        $first = array_shift($sections);
        $banner = new Paragraph(new Run(self::MARK.'. Pay for this course on the Usage page to make the final document.', true), 'ltr', 'center');
        array_unshift($sections, new Section([$banner, ...$first->blocks], $first->orientation));

        return new Tree($tree->title.' (preview)', $sections, $tree->lang, self::MARK.($tree->footer !== null ? ' · '.$tree->footer : ''), true);
    }
}
