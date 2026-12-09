<?php

namespace App\Domain\Grades\Enums;

enum EvaluationStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Closed = 'closed';
}
