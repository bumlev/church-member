<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class StoreSpiritualGiftRequest extends StoreLookupRequest
{
    protected function label(): string
    {
        return 'spiritual gift';
    }

    protected function existingNames(): Builder
    {
        return DB::table('spiritual_gift');
    }
}
