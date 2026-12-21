<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\ProviderCredential;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class IntegrationCredentialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_credentials_are_encrypted_scoped_and_not_returned_to_browser(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $org = Organization::where('slug', 'synbarra')->firstOrFail();
        $other = Organization::create(['name' => 'Other', 'slug' => 'other']);
        $admin = User::factory()->create(['organization_id' => $org->id])->assignRole('admin');
        $otherAdmin = User::factory()->create(['organization_id' => $other->id])->assignRole('admin');
        $editor = User::factory()->create(['organization_id' => $org->id])->assignRole('editor');
        $this->actingAs($editor)->get('/admin/integrations')->assertForbidden();
        $this->put('/admin/integrations/gemini', ['api_key' => 'test-secret', 'model' => 'model-id'])->assertForbidden();
        $this->actingAs($admin)->put('/admin/integrations/unknown', [])->assertNotFound();
        $this->put('/admin/integrations/gemini', ['api_key' => 'test-secret'])->assertSessionHasErrors('model');
        $this->assertNull(session()->getOldInput('api_key'));
        $this->put('/admin/integrations/gemini', ['api_key' => 'test-secret', 'model' => 'model-id'])->assertRedirect();
        $credential = ProviderCredential::firstOrFail();
        $this->assertSame('test-secret', $credential->api_key);
        $this->assertNotSame('test-secret', DB::table('provider_credentials')->value('api_key'));
        $this->get('/admin/integrations')->assertInertia(fn (Assert $page) => $page->has('providers', 8)->where('providers.6.configured', true)->missing('providers.6.api_key'));
        $this->get('/admin/integrations')->assertDontSee('test-secret');
        $this->put('/admin/integrations/gemini', ['api_key' => '', 'model' => 'new-model'])->assertRedirect();
        $this->assertSame('test-secret', $credential->fresh()->api_key);
        $this->put('/admin/integrations/facebook', ['client_id' => 'app-id', 'client_secret' => 'test-oauth-secret'])->assertRedirect();
        $this->assertNotSame('test-oauth-secret', DB::table('provider_credentials')->where('provider', 'facebook')->value('client_secret'));
        $this->actingAs($otherAdmin)->get('/admin/integrations')->assertInertia(fn (Assert $page) => $page->where('providers.6.configured', false));
        $this->delete('/admin/integrations/gemini')->assertRedirect();
        $this->assertModelExists($credential);
        $this->actingAs($admin)->delete('/admin/integrations/gemini')->assertRedirect();
        $this->assertModelMissing($credential);
    }
}