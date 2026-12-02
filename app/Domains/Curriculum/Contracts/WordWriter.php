<?php

namespace App\Domains\Curriculum\Contracts;

use App\Domains\Curriculum\Documents\Tree;

/**
 * Writes a document tree as a Word file (CURRICULUM_BUILD_SPEC §11, rule 4).
 * The binding is `Documents\DocxWriter`, which writes WordprocessingML by
 * hand (ADR-048); a library could stand behind this instead.
 */
interface WordWriter
{
    /** The .docx file's bytes. */
    public function write(Tree $tree): string;
}
