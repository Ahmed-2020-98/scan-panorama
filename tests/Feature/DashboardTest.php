<?php

namespace Tests\Feature;

use App\Models\MedicalCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_staff_can_visit_the_dashboard(): void
    {
        $this->actingAs(User::factory()->reception()->create());

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_doctors_can_not_visit_the_dashboard(): void
    {
        $this->actingAs(User::factory()->doctor()->create());

        $this->get(route('dashboard'))->assertForbidden();
    }

    /** Walking every ready file once per case made the live dashboard take over 20 seconds. */
    public function test_ready_files_of_a_case_are_looked_up_by_case(): void
    {
        $query = MedicalCase::query()->whereHas('files', fn ($q) => $q->where('storage_status', 'ready'));
        $plan = collect(DB::select('EXPLAIN QUERY PLAN '.$query->toRawSql()))->pluck('detail')->implode("\n");

        $this->assertStringContainsString('medical_case_id=? AND storage_status=?', $plan);
    }
}
