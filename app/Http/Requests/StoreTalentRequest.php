<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class StoreTalentRequest extends StoreLookupRequest
{
    protected function label(): string
    {
        return 'talent';
    }

    protected function existingNames(): Builder
    {
        return DB::table('talent');
    }
}
