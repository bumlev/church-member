<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;

/**
 * Fails when a lookup value with the same name already exists.
 * The comparison ignores case and surrounding spaces, so "Teaching" and " teaching "
 * count as duplicates on every database driver (MySQL and the SQLite test DB alike).
 */
class UniqueLookupName implements ValidationRule
{
    /**
     * @param Builder $query  Query over the rows the name must be unique among
     *                        (e.g. a whole table, or the faculties of one education level).
     * @param string  $column The fully qualified name column to compare against.
     */
    public function __construct(
        private readonly Builder $query,
        private readonly string $column = 'name',
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $exists = $this->query
            ->whereRaw("LOWER(TRIM({$this->column})) = ?", [mb_strtolower(trim($value))])
            ->exists();

        if ($exists) {
            $fail('This :attribute already exists.');
        }
    }
}
