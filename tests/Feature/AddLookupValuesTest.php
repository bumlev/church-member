<?php

namespace Tests\Feature;

use App\Models\ChurchResponsibility;
use App\Models\Department;
use App\Models\Education;
use App\Models\Faculty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AddLookupValuesTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsUser(): static
    {
        return $this->actingAs(User::factory()->create(), 'sanctum');
    }

    /**
     * The four flat lookup lists: [POST/GET path, table].
     */
    public static function simpleLookups(): array
    {
        return [
            'occupation'     => ['/api/v1/members/occupations', 'occupation'],
            'talent'         => ['/api/v1/members/talents', 'talent'],
            'spiritual gift' => ['/api/v1/members/spiritual-gifts', 'spiritual_gift'],
            'education'      => ['/api/v1/members/educations', 'education'],
        ];
    }

    // ── Flat lookups (occupation, talent, spiritual gift, education) ─────────

    #[DataProvider('simpleLookups')]
    public function test_it_creates_a_lookup_value_and_lists_it(string $path, string $table): void
    {
        $response = $this->actingAsUser()
            ->postJson($path, ['name' => '  Gardening  '])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Gardening');

        $this->assertDatabaseHas($table, ['id' => $response->json('data.id'), 'name' => 'Gardening']);

        $this->getJson($path)->assertOk()->assertJsonFragment(['name' => 'Gardening']);
    }

    #[DataProvider('simpleLookups')]
    public function test_it_rejects_a_duplicate_name_ignoring_case(string $path, string $table): void
    {
        DB::table($table)->insert(['name' => 'Gardening']);

        $this->actingAsUser()
            ->postJson($path, ['name' => ' gardening '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertSame(1, DB::table($table)->count());
    }

    #[DataProvider('simpleLookups')]
    public function test_it_validates_the_name(string $path): void
    {
        $this->actingAsUser()->postJson($path, [])
            ->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->actingAsUser()->postJson($path, ['name' => str_repeat('a', 101)])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    #[DataProvider('simpleLookups')]
    public function test_it_requires_authentication(string $path): void
    {
        $this->postJson($path, ['name' => 'Gardening'])->assertUnauthorized();
    }

    // ── Faculties (scoped to an education level) ─────────────────────────────

    public function test_it_creates_a_faculty_linked_to_the_education_level(): void
    {
        $education = Education::create(['name' => 'Bachelor']);

        $response = $this->actingAsUser()
            ->postJson("/api/v1/members/educations/{$education->id}/faculties", ['name' => 'Engineering'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Engineering');

        $this->assertDatabaseHas('education_faculty', [
            'education_id' => $education->id,
            'faculty_id'   => $response->json('data.id'),
        ]);

        $this->getJson("/api/v1/members/educations/{$education->id}/faculties")
            ->assertOk()
            ->assertJsonFragment(['name' => 'Engineering']);
    }

    public function test_it_reuses_an_existing_faculty_for_another_education_level(): void
    {
        $bachelor = Education::create(['name' => 'Bachelor']);
        $masters  = Education::create(['name' => 'Masters']);
        $faculty  = Faculty::create(['name' => 'Engineering']);
        $bachelor->faculties()->attach($faculty->id);

        $this->actingAsUser()
            ->postJson("/api/v1/members/educations/{$masters->id}/faculties", ['name' => 'engineering'])
            ->assertCreated()
            ->assertJsonPath('data.id', $faculty->id);

        $this->assertSame(1, Faculty::count());
        $this->assertDatabaseHas('education_faculty', ['education_id' => $masters->id, 'faculty_id' => $faculty->id]);
    }

    public function test_it_rejects_a_faculty_already_linked_to_the_education_level(): void
    {
        $education = Education::create(['name' => 'Bachelor']);
        $education->faculties()->attach(Faculty::create(['name' => 'Engineering'])->id);

        $this->actingAsUser()
            ->postJson("/api/v1/members/educations/{$education->id}/faculties", ['name' => 'ENGINEERING'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_it_returns_404_for_an_unknown_education_level(): void
    {
        $this->actingAsUser()
            ->postJson('/api/v1/members/educations/999/faculties', ['name' => 'Engineering'])
            ->assertNotFound();
    }

    // ── Church responsibilities (scoped to a department) ─────────────────────

    public function test_it_creates_a_church_responsibility_in_the_department(): void
    {
        $department = Department::where('name', 'YOUTH')->firstOrFail();

        $response = $this->actingAsUser()
            ->postJson("/api/v1/members/departments/{$department->id}/church-responsibilities", ['name' => 'Youth Leader'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Youth Leader');

        $this->assertDatabaseHas('church_responsibility', [
            'id'            => $response->json('data.id'),
            'name'          => 'Youth Leader',
            'department_id' => $department->id,
        ]);

        $this->getJson("/api/v1/members/departments/{$department->id}/church-responsibilities")
            ->assertOk()
            ->assertJsonFragment(['name' => 'Youth Leader']);
    }

    public function test_the_same_responsibility_name_is_allowed_in_another_department_only(): void
    {
        $mothers = Department::where('name', 'MOTHERS')->firstOrFail();
        $fathers = Department::where('name', 'FATHERS')->firstOrFail();
        ChurchResponsibility::create(['name' => 'Coordinator', 'department_id' => $mothers->id]);

        $this->actingAsUser()
            ->postJson("/api/v1/members/departments/{$mothers->id}/church-responsibilities", ['name' => 'coordinator'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->actingAsUser()
            ->postJson("/api/v1/members/departments/{$fathers->id}/church-responsibilities", ['name' => 'Coordinator'])
            ->assertCreated();
    }

    public function test_it_returns_404_for_an_unknown_department(): void
    {
        $this->actingAsUser()
            ->postJson('/api/v1/members/departments/999/church-responsibilities', ['name' => 'Leader'])
            ->assertNotFound();
    }

    // ── New departments migration ────────────────────────────────────────────

    public function test_the_migration_adds_the_new_departments(): void
    {
        $this->actingAsUser()
            ->getJson('/api/v1/members/departments')
            ->assertOk()
            ->assertJsonFragment(['name' => 'MOTHERS'])
            ->assertJsonFragment(['name' => 'CHILDREN'])
            ->assertJsonFragment(['name' => 'FATHERS'])
            ->assertJsonFragment(['name' => 'YOUTH'])
            ->assertJsonFragment(['name' => 'INTERCESSION'])
            ->assertJsonFragment(['name' => 'RESOURCE MOBILIZATION']);
    }

    public function test_the_migration_keeps_existing_data_and_does_not_duplicate(): void
    {
        $migration = require database_path('migrations/2026_11_28_000001_add_new_departments.php');

        $worship = Department::create(['name' => 'WORSHIP']);
        ChurchResponsibility::create(['name' => 'Choir', 'department_id' => $worship->id]);
        $before = Department::count();

        $migration->up();

        $this->assertSame($before, Department::count());
        $this->assertSame(1, Department::where('name', 'YOUTH')->count());
        $this->assertDatabaseHas('church_responsibility', ['name' => 'Choir', 'department_id' => $worship->id]);
    }
}
