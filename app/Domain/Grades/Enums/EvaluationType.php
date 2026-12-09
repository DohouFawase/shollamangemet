<?php

namespace App\Domain\Grades\Enums;

enum EvaluationType: string
{
    case Interrogation = 'interrogation';
    case DevoirSurveille = 'devoir_surveille';
    case Composition = 'composition';
    case Pratique = 'pratique';
    case Orale = 'orale';
    case Autre = 'autre';
}
