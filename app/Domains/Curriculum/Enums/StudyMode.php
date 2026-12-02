<?php

namespace App\Domains\Curriculum\Enums;

/** Full time or part time (the course document, part A). */
enum StudyMode: string
{
    case FullTime = 'full_time';
    case PartTime = 'part_time';
}
