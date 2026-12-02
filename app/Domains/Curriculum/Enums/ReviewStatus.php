<?php

namespace App\Domains\Curriculum\Enums;

/** A review comment's state: open, answered by the course's writers, or closed. */
enum ReviewStatus: string
{
    case Open = 'open';
    case Answered = 'answered';
    case Closed = 'closed';
}
