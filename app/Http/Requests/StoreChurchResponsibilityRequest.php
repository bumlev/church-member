<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class StoreChurchResponsibilityRequest extends StoreLookupRequest
{
    protected function label(): string
    {
        return 'church responsibility';
    }

    /**
     * A church responsibility name only has to be unique within the department in the route.
     */
    protected function existingNames(): Builder
    {
        return DB::table('church_responsibility')
            ->where('department_id', $this->route('department')->id);
    }
}
