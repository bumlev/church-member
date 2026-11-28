<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartmentSeeder extends Seeder
{
    /**
     * Seed the department lookup table.
     */
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('department')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        DB::table('department')->insert([
            ['name' => 'STUDY & DEVELOPMENT'],
            ['name' => 'FINANCE'],
            ['name' => 'WORSHIP'],
            ['name' => 'FELLOWSHIP'],
            ['name' => 'EVANGELISM'],
            ['name' => 'MINISTRY'],
            ['name' => 'DISCIPLESHIP'],
            // Added later. Keep them after the original seven so the hard-coded
            // department IDs 1-7 in ChurchResponsibilitySeeder stay valid.
            ['name' => 'MOTHERS'],
            ['name' => 'CHILDREN'],
            ['name' => 'FATHERS'],
            ['name' => 'YOUTH'],
            ['name' => 'INTERCESSION'],
            ['name' => 'RESOURCE MOBILIZATION'],
        ]);
    }
}

