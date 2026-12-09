<?php

namespace App\Domain\Grades\Enums;

enum GradeMarkStatus: string
{
    case Graded = 'graded';
    case Absent = 'absent';
    case Excused = 'excused';
    case Exempted = 'exempted';
}
