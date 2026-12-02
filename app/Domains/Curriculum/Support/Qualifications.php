<?php

namespace App\Domains\Curriculum\Support;

/**
 * The qualification types of the Maldives National Qualifications Framework
 * (MNQF V2.2 §5.4), each with its level and the fewest credits it may carry.
 * The course form offers these; S3's checks read the minimums (K23) from the
 * office's framework rows, which start from this list.
 */
final class Qualifications
{
    /** @var array<string, array{level: int, min_credits: int}> */
    public const TYPES = [
        'certificate_1' => ['level' => 1, 'min_credits' => 10],
        'certificate_2' => ['level' => 2, 'min_credits' => 30],
        'certificate_3' => ['level' => 3, 'min_credits' => 40],
        'certificate_4' => ['level' => 4, 'min_credits' => 120],
        'diploma' => ['level' => 5, 'min_credits' => 120],
        'advanced_diploma' => ['level' => 6, 'min_credits' => 240],
        'associate_degree' => ['level' => 6, 'min_credits' => 240],
        'bachelor' => ['level' => 7, 'min_credits' => 360],
        'bachelor_honours' => ['level' => 7, 'min_credits' => 480],
        'graduate_certificate' => ['level' => 8, 'min_credits' => 60],
        'graduate_diploma' => ['level' => 8, 'min_credits' => 120],
        'masters' => ['level' => 9, 'min_credits' => 120],
        'doctorate' => ['level' => 10, 'min_credits' => 360],
    ];
}
