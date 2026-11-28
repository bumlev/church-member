<?php

namespace App\Services;

use App\Models\ChurchResponsibility;
use App\Models\Department;
use Illuminate\Database\Eloquent\Collection;

class ChurchResponsibilityService
{
    /**
     * Return all church responsibilities available for the given department, ordered alphabetically.
     * Used to populate the church responsibility multi-select on the member registration form.
     */
    public static function getByDepartment(Department $department): Collection
    {
        return $department->church_responsibilities()->orderBy('name')->get();
    }

    /**
     * Add a church responsibility to the given department.
     */
    public static function create(Department $department, array $data): ChurchResponsibility
    {
        return $department->church_responsibilities()->create(['name' => trim($data['name'])]);
    }
}
