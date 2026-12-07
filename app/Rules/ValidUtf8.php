<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Rejects text that is not valid UTF-8 (e.g. a client sending Windows-1252).
 * Without it, SQLite stores the bytes and every later JSON response that
 * includes them fails with 500, breaking the list for all users.
 */
class ValidUtf8 implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && ! mb_check_encoding($value, 'UTF-8')) {
            $fail('O campo :attribute tem caracteres inválidos (o texto tem de ser UTF-8).');
        }
    }
}
