<?php

namespace App\Domains\Curriculum\Enums;

/** The documents of CURRICULUM_BUILD_SPEC §4. */
enum DocumentType: string
{
    case SubjectOutline = 'D1';
    case ApprovalForm = 'D2';
    case CourseDocument = 'D3';
    case MqaOutline = 'D4';
    case ReadingCopy = 'D5';
    case MqaProgramme = 'D6';
}
