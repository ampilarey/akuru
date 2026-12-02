<?php

namespace App\Domains\Curriculum\Enums;

/** Whether a subject is core to a course or one of an elective group. */
enum StructureKind: string
{
    case Core = 'core';
    case Elective = 'elective';
}
