<?php

namespace App\Domain\Grades\Enums;

enum GradingRegime: string
{
    case Trimestrial = 'trimestrial';
    case Semestrial = 'semestrial';
}
