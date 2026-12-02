<?php

namespace App\Domains\Curriculum\Enums;

/** A workspace is in use, or the office has suspended it (its members cannot open it). */
enum WorkspaceStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}
