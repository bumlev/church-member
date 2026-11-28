<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Departments added on top of the existing seven.
     * Upper-case to match the existing naming (WORSHIP, FINANCE, ...).
     */
    private array $departments = [
        'MOTHERS',
        'CHILDREN',
        'FATHERS',
        'YOUTH',
        'INTERCESSION',
        'RESOURCE MOBILIZATION',
    ];

    /**
     * Run the migrations.
     * Inserts each new department only when it is missing. Existing departments,
     * church responsibilities and member links are left untouched (no truncate).
     */
    public function up(): void
    {
        foreach ($this->departments as $name) {
            $exists = DB::table('department')
                ->whereRaw('UPPER(TRIM(name)) = ?', [$name])
                ->exists();

            if (! $exists) {
                DB::table('department')->insert(['name' => $name]);
            }
        }
    }

    /**
     * Reverse the migrations.
     * Removes the new departments only when nothing references them yet, because
     * deleting a department cascades to members' department/responsibility links.
     */
    public function down(): void
    {
        $ids = DB::table('department')->whereIn('name', $this->departments)->pluck('id');

        $inUse = DB::table('church_responsibility')->whereIn('department_id', $ids)->exists()
            || DB::table('member_department_church_responsibility')->whereIn('department_id', $ids)->exists();

        if (! $inUse) {
            DB::table('department')->whereIn('id', $ids)->delete();
        }
    }
};
