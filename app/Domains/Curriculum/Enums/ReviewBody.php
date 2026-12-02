<?php

namespace App\Domains\Curriculum\Enums;

/** Who a review comment comes from (CURRICULUM_BUILD_SPEC §3, §10). */
enum ReviewBody: string
{
    case Faculty = 'faculty';
    case Coc = 'coc';
    case Mqa = 'mqa';
}
