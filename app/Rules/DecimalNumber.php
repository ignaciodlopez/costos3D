<?php

namespace App\Rules;

use App\Support\Decimal;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Valida un número escrito por el usuario aceptando coma decimal ("0,35").
 * Reemplaza a la regla "numeric" de Laravel, que solo acepta punto.
 */
class DecimalNumber implements ValidationRule
{
    public function __construct(
        private readonly int|float|string|null $min = null,
        private readonly int|float|string|null $max = null,
    ) {}

    public static function nonNegative(int|float|string|null $max = null): self
    {
        return new self(0, $max);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $number = Decimal::parse($value);

        if ($number === null) {
            $fail('validation.numeric')->translate();

            return;
        }

        if ($this->min !== null && $number->isLessThan(Decimal::of($this->min))) {
            $fail('validation.min.numeric')->translate(['min' => Decimal::format($this->min, 4, true)]);
        }

        if ($this->max !== null && $number->isGreaterThan(Decimal::of($this->max))) {
            $fail('validation.max.numeric')->translate(['max' => Decimal::format($this->max, 4, true)]);
        }
    }
}
