<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class StoreOccupationRequest extends StoreLookupRequest
{
    protected function label(): string
    {
        return 'occupation';
    }

    protected function existingNames(): Builder
    {
        return DB::table('occupation');
    }
}
