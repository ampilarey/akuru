<?php

namespace App\Domains\Curriculum\Enums;

/** A course's stage on its way to accreditation (spec §3): drafting, the faculty committee, CoC, MQA, accredited. */
enum CourseStage: string
{
    case Drafting = 'drafting';
    case Faculty = 'faculty';
    case Coc = 'coc';
    case Mqa = 'mqa';
    case Accredited = 'accredited';
}
