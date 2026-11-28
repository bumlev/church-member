<?php

namespace App\Services;

use App\Models\Education;
use App\Models\Faculty;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class FacultyService
{
    /**
     * Return all faculties available for the given education level, ordered alphabetically.
     * Used to populate the faculty multi-select on the member registration form.
     */
    public static function getByEducation(Education $education): Collection
    {
        return $education->faculties()->orderBy('name')->get();
    }

    /**
     * Add a faculty to the given education level.
     * A faculty with the same name (ignoring case) is reused if it already exists under
     * another education level, so only the education_faculty link is added.
     */
    public static function create(Education $education, array $data): Faculty
    {
        $name = trim($data['name']);

        return DB::transaction(function () use ($education, $name) {
            $faculty = Faculty::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])->first()
                ?? Faculty::create(['name' => $name]);

            $education->faculties()->syncWithoutDetaching([$faculty->id]);

            return $faculty;
        });
    }
}
