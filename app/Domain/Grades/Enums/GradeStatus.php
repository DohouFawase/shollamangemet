<?php

namespace App\Domain\Grades\Enums;

enum GradeStatus: string
{
    case Entered = 'entered';
    case Validated = 'validated';
}
