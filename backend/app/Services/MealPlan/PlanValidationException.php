<?php

namespace App\Services\MealPlan;

use RuntimeException;

/** The AI's plan broke a rule. The problems are sent back to the model on the next attempt. */
class PlanValidationException extends RuntimeException
{
    /**
     * @param  list<string>  $problems
     * @param  array|null  $result  the assembled plan when cost was the only problem (usable as a last resort)
     */
    public function __construct(public readonly array $problems, public readonly ?array $result = null)
    {
        parent::__construct(implode('; ', $problems));
    }
}
