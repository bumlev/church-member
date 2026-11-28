<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class StoreFacultyRequest extends StoreLookupRequest
{
    protected function label(): string
    {
        return 'faculty';
    }

    /**
     * A faculty name only has to be unique within the education level in the route:
     * the same faculty may already exist under another level and will be reused.
     */
    protected function existingNames(): Builder
    {
        return DB::table('faculty')
            ->join('education_faculty', 'education_faculty.faculty_id', '=', 'faculty.id')
            ->where('education_faculty.education_id', $this->route('education')->id);
    }

    protected function nameColumn(): string
    {
        return 'faculty.name';
    }
}
