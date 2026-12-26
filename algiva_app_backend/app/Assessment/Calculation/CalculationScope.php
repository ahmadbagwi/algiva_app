<?php

namespace App\Assessment\Calculation;

// Scope identifiers match Definition::MEANS. Only Indicator has an approved rule.
enum CalculationScope: string
{
    case Indicator = 'indicator';
    case CoreValue = 'core_value';
    case Overall = 'overall';
}
