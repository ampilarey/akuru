<?php

namespace App\Domains\Curriculum\Enums;

/** What a line under a week is: a subtopic, a lesson objective or a reading. */
enum WeekItemKind: string
{
    case Subtopic = 'subtopic';
    case Objective = 'objective';
    case Reading = 'reading';
}
