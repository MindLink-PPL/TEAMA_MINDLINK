<?php

namespace App\Rules;

use App\Services\ProfanityFilterService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NoOffensiveWords implements ValidationRule
{
    public function __construct(
        protected ?ProfanityFilterService $filter = null
    ) {
        $this->filter = $filter ?? app(ProfanityFilterService::class);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        if ($this->filter->containsOffensiveWords($value)) {
            $fail("Your {$attribute} contains offensive or inappropriate language. Please remove any offensive words before submitting.");
        }
    }
}