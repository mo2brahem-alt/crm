<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Support\ProjectMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClientPortalAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_users_only_see_their_own_projects_and_cannot_open_other_clients_projects(): void
    {
        $clientA = Client::query()->create([
            'name' => 'عميل أول',
            'company_name' => 'شركة أولى',
            'email' => 'client-a@example.test',
        ]);

        $clientB = Client::query()->create([
            'name' => 'عميل ثانٍ',
            'company_name' => 'شركة ثانية',
            'email' => 'client-b@example.test',
        ]);

        $projectA = Project::query()->create([
            'client_id' => $clientA->id,
            'name' => 'مشروع العميل الأول',
            'slug' => 'client-a-project',
            'type' => 'website',
            'status' => 'in_progress',
            ...ProjectMetrics::financials(10000, 6000),
        ]);

        $projectB = Project::query()->create([
            'client_id' => $clientB->id,
            'name' => 'مشروع العميل الثاني',
            'slug' => 'client-b-project',
            'type' => 'mobile_app',
            'status' => 'new',
            ...ProjectMetrics::financials(20000, 9000),
        ]);

        $clientUser = User::query()->create([
            'name' => 'بوابة العميل الأول',
            'email' => 'portal@example.test',
            'password' => 'password',
            'role' => 'client',
            'client_id' => $clientA->id,
        ]);

        $this->actingAs($clientUser)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Projects/Index')
                ->has('projects.data', 1)
                ->where('projects.data.0.id', $projectA->id)
                ->where('projects.data.0.name', $projectA->name)
            );

        $this->actingAs($clientUser)
            ->get(route('projects.show', $projectB))
            ->assertForbidden();
    }
}
