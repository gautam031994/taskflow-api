<?php

namespace Tests\Feature\Tenant;

use App\Models\Organization;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_and_last_admin_boundaries(): void
    {
        // seed roles and permissions
        $this->seed(RoleAndPermissionSeeder::class);

        // create two tenant organizations and admins
        $orgA = Organization::create(['name' => 'Org A', 'slug' => 'org-a']);
        $adminA = User::withoutGlobalScopes()->create(['organization_id' => $orgA->id, 'name' => 'A', 'email' => 'a@test.com', 'password' => 'password123']);
        $adminA->assignRole('admin');

        $orgB = Organization::create(['name' => 'Org B', 'slug' => 'org-b']);
        $adminB = User::withoutGlobalScopes()->create(['organization_id' => $orgB->id, 'name' => 'B', 'email' => 'b@test.com', 'password' => 'password123']);
        $adminB->assignRole('admin');

        // create projects and a task owned by Org B
        $projA = Project::withoutGlobalScopes()->create(['organization_id' => $orgA->id, 'name' => 'PA', 'status' => 'active', 'created_by' => $adminA->id]);
        $projB = Project::withoutGlobalScopes()->create(['organization_id' => $orgB->id, 'name' => 'PB', 'status' => 'active', 'created_by' => $adminB->id]);
        $taskB = Task::withoutGlobalScopes()->create(['organization_id' => $orgB->id, 'project_id' => $projB->id, 'title' => 'TB', 'status' => 'todo', 'priority' => 'high', 'created_by' => $adminB->id]);

        // assert cross-tenant read, cross-org assignment, and last-admin demotion fail
        $this->actingAs($adminA);
        $this->assertContains($this->getJson("/api/v1/projects/{$projB->id}/tasks/{$taskB->id}")->status(), [403, 404]);
        $this->postJson("/api/v1/projects/{$projA->id}/tasks", ['title' => 'T', 'status' => 'todo', 'priority' => 'low', 'assigned_to' => $adminB->id])->assertStatus(422);
        $this->assertContains($this->putJson("/api/v1/organization/members/{$adminA->id}/role", ['role' => 'user'])->status(), [403, 422]);
    }
}
