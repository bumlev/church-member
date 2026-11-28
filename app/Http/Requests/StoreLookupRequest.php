<?php

namespace App\Http\Requests;

use App\Rules\UniqueLookupName;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared validation for adding a value to a member form lookup list
 * (occupation, talent, spiritual gift, education, faculty, church responsibility).
 */
abstract class StoreLookupRequest extends FormRequest
{
    /**
     * Human-readable name of the lookup, used in error messages (e.g. "talent").
     */
    abstract protected function label(): string;

    /**
     * Query over the existing rows the new name must not duplicate.
     */
    abstract protected function existingNames(): Builder;

    /**
     * Name column used by existingNames(), qualified when the query joins tables.
     */
    protected function nameColumn(): string
    {
        return 'name';
    }

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                new UniqueLookupName($this->existingNames(), $this->nameColumn()),
            ],
        ];
    }

    public function messages(): array
    {
        $label = ucfirst($this->label());

        return [
            'name.required' => "{$label} name is required.",
            'name.string'   => "{$label} name must be a string.",
            'name.max'      => "{$label} name may not be greater than 100 characters.",
        ];
    }

    public function attributes(): array
    {
        return ['name' => $this->label()];
    }
}
