<?php

namespace App\Domains\Curriculum\Enums;

/** A pre-requisite or a co-requisite. */
enum RequisiteKind: string
{
    case Pre = 'pre';
    case Co = 'co';
}
