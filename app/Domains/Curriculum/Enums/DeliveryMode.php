<?php

namespace App\Domains\Curriculum\Enums;

/** How a course or subject is delivered (spec §5; MQA's delivery modalities). */
enum DeliveryMode: string
{
    case FaceToFace = 'face_to_face';
    case Blended = 'blended';
    case Distance = 'distance';
    case Online = 'online';
}
