<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NoSpecialCharacters implements ValidationRule
{
    /**
     * Characters that are not allowed in legislative text fields.
     * & should be written as AND, and HTML-sensitive characters are blocked.
     */
    protected string $forbidden = '/[&<>"\'@#]/u';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match($this->forbidden, $value)) {
            $fail('The :attribute must not contain special characters (& < > " \' @ #). Use AND instead of &.');
        }
    }
}

