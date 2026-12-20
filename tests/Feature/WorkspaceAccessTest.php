<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_permissions_and_scoped_section_binding(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/dashboard')->assertForbidden();

        $client = User::factory()->create()->assignRole('client');
        $this->actingAs($client)->get('/admin/posts')->assertForbidden();

        $editor = User::factory()->create()->assignRole('editor');
        $this->actingAs($editor)->get('/admin/dashboard')->assertOk();
        $this->get('/admin/posts')->assertOk();
        $this->get('/admin/pages')->assertOk();
        $this->get('/admin/settings')->assertForbidden();
        $this->post('/admin/settings', ['site_name' => 'Unauthorized'])->assertForbidden();

        $page = Page::create(['title' => 'One', 'slug' => 'one']);
        $other = Page::create(['title' => 'Two', 'slug' => 'two']);
        $section = $other->sections()->create(['key' => 'hero', 'title' => 'Original']);
        $this->put("/admin/pages/{$page->id}/sections/{$section->id}", [
            'title' => 'Changed', 'content' => ['headline' => 'Hello'], 'is_active' => true,
        ])->assertNotFound();
        $this->assertSame('Original', $section->fresh()->title);

        $admin = User::factory()->create()->assignRole('admin');
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
        $this->get('/admin/cms-preview')->assertOk();
    }
}