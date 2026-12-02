<?php

namespace App\Domains\Curriculum\Enums;

/** Whether an assessment task is done with materials to hand. */
enum Aided: string
{
    case Aided = 'aided';
    case Unaided = 'unaided';
    case Either = 'either';
}
