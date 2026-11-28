<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class StoreEducationRequest extends StoreLookupRequest
{
    protected function label(): string
    {
        return 'education level';
    }

    protected function existingNames(): Builder
    {
        return DB::table('education');
    }
}
