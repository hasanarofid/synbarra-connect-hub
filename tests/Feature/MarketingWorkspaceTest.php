<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Organization;
use App\Models\SocialAccount;
use App\Models\User;
use Database\Seeders\MarketingWorkspaceSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketingWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_and_account_crud_are_scoped_to_organization(): void
    {
        $this->seed([RoleAndPermissionSeeder::class, MarketingWorkspaceSeeder::class]);
        $organization = Organization::where('slug', 'synbarra')->firstOrFail();
        $admin = User::factory()->create(['organization_id' => $organization->id])->assignRole('admin');
        $editor = User::factory()->create(['organization_id' => $organization->id])->assignRole('editor');
        $foreign = Organization::create(['name' => 'Other', 'slug' => 'other']);
        $foreignBrand = $foreign->brands()->create(['name' => 'Other brand', 'slug' => 'other-brand']);
        $foreignAccount = $foreignBrand->socialAccounts()->create(['platform' => 'instagram', 'account_name' => 'Other', 'handle' => 'other']);
        Storage::fake('local');

        $this->actingAs($editor)->get('/admin/brands')->assertForbidden();
        $this->actingAs($admin)->get('/admin/brands')->assertOk();
        $this->get('/admin/social-accounts')->assertOk();
        $this->get('/admin/dashboard')->assertOk();
        $this->get('/admin/brands/'.$foreignBrand->id.'/edit')->assertNotFound();
        $this->delete('/admin/social-accounts/'.$foreignAccount->id)->assertNotFound();
        $this->post('/admin/brands', ['name' => 'Test', 'slug' => 'Test', 'colors' => ['bad']])->assertSessionHasErrors('colors.0');

        $data = ['name' => 'Test Brand', 'slug' => 'Test Brand', 'website' => 'https://example.com', 'colors' => ['#123456'], 'logo' => UploadedFile::fake()->image('logo.png')];
        $this->post('/admin/brands', $data)->assertRedirect(route('admin.brands.index'));
        $brand = Brand::where('slug', 'test-brand')->firstOrFail();
        $this->assertEquals($organization->id, $brand->organization_id);
        Storage::disk('local')->assertExists($brand->logo_path);
        $this->get('/admin/brands/'.$brand->id.'/logo')->assertOk();
        $this->put('/admin/brands/'.$brand->id, ['name' => 'Updated', 'slug' => 'test-brand'])->assertRedirect(route('admin.brands.index'));
        $this->assertSame('Updated', $brand->fresh()->name);
        $this->assertSame([], $brand->fresh()->colors);

        $account = ['brand_id' => $brand->id, 'platform' => 'instagram', 'account_name' => 'Account', 'handle' => '@Example', 'is_active' => true];
        $this->post('/admin/social-accounts', [...$account, 'brand_id' => $foreignBrand->id])->assertSessionHasErrors('brand_id');
        $this->post('/admin/social-accounts', $account)->assertRedirect();
        $social = SocialAccount::where('brand_id', $brand->id)->firstOrFail();
        $this->assertSame('Example', $social->handle);
        $this->post('/admin/social-accounts', $account)->assertSessionHasErrors('handle');
        $this->put('/admin/social-accounts/'.$social->id, [...$account, 'is_active' => false])->assertRedirect();
        $this->assertFalse($social->fresh()->is_active);
        $this->delete('/admin/brands/'.$brand->id)->assertSessionHas('error');
        $this->delete('/admin/social-accounts/'.$social->id)->assertRedirect();
        $this->delete('/admin/brands/'.$brand->id)->assertRedirect();
        $this->assertModelMissing($brand);
        Storage::disk('local')->assertMissing($brand->logo_path);
    }
}