<?php

namespace App\Domains\Curriculum\Enums;

/** A subject's core or supplementary text (spec §5, section 8). */
enum TextKind: string
{
    case Core = 'core';
    case Supplementary = 'supplementary';
}
