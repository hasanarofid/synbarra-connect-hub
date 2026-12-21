<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\MediaAsset;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContentStudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_and_media_crud_validate_brand_ownership_and_usage(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $organization = Organization::where('slug', 'synbarra')->firstOrFail();
        $brand = $organization->brands()->create(['name' => 'Brand A', 'slug' => 'brand-a']);
        $secondBrand = $organization->brands()->create(['name' => 'Brand B', 'slug' => 'brand-b']);
        $foreign = Organization::create(['name' => 'Other', 'slug' => 'other']);
        $foreignBrand = $foreign->brands()->create(['name' => 'Foreign', 'slug' => 'foreign']);
        $editor = User::factory()->create(['organization_id' => $organization->id])->assignRole('editor');
        $outsider = User::factory()->create(['organization_id' => $foreign->id])->assignRole('admin');
        $client = User::factory()->create(['organization_id' => $organization->id])->assignRole('client');
        Storage::fake('local');

        $this->actingAs($client)->get('/admin/media')->assertForbidden();
        $this->get('/admin/contents')->assertForbidden();
        $this->actingAs($editor)->get('/admin/media')->assertOk();
        $this->get('/admin/contents/create')->assertOk();
        $this->post('/admin/media', ['brand_id' => $foreignBrand->id, 'name' => 'Foreign', 'file' => UploadedFile::fake()->image('foreign.png')])->assertSessionHasErrors('brand_id');
        $this->post('/admin/media', ['brand_id' => $brand->id, 'name' => 'Unsafe', 'file' => UploadedFile::fake()->create('bad.svg', 1, 'image/svg+xml')])->assertSessionHasErrors('file');
        $this->post('/admin/media', ['brand_id' => $brand->id, 'name' => 'Poster', 'tags' => ['promo'], 'file' => UploadedFile::fake()->image('poster.png', 300, 200)])->assertRedirect();
        $asset = MediaAsset::firstOrFail();
        Storage::disk('local')->assertExists($asset->path);
        $this->assertSame(300, $asset->width);
        $this->assertSame(200, $asset->height);
        $this->get('/admin/media/'.$asset->id.'/file')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/admin/media/'.$asset->id.'/file?download=1')->assertDownload('poster.png');
        $this->put('/admin/media/'.$asset->id, ['name' => 'Poster updated', 'tags' => ['new']])->assertRedirect();
        $this->get('/admin/media?search=Poster')->assertInertia(fn (Assert $page) => $page->where('assets.total', 1)->where('assets.data.0.name', 'Poster updated')->missing('assets.data.0.path'));

        $payload = ['brand_id' => $brand->id, 'title' => 'Campaign idea', 'language' => 'id', 'status' => 'draft', 'caption' => 'Base', 'hashtags' => [], 'media_ids' => [$asset->id], 'publications' => [
            ['platform' => 'instagram', 'caption' => 'Instagram variant', 'hashtags' => ['#brand'], 'cta' => 'Try'],
            ['platform' => 'linkedin', 'caption' => 'LinkedIn variant', 'hashtags' => [], 'cta' => null],
        ]];
        $this->post('/admin/contents', [...$payload, 'brand_id' => $secondBrand->id])->assertSessionHasErrors('media_ids.0');
        $this->post('/admin/contents', [...$payload, 'status' => 'published'])->assertSessionHasErrors('status');
        $this->post('/admin/contents', $payload)->assertRedirect(route('admin.contents.index'));
        $content = Content::firstOrFail();
        $this->assertEquals($editor->id, $content->owner_id);
        $this->assertCount(2, $content->publications);
        $this->assertCount(1, $content->media);
        $this->get('/admin/contents/'.$content->id.'/edit')->assertOk();
        $this->get('/admin/contents?platform=linkedin')->assertInertia(fn (Assert $page) => $page->where('contents.total', 1)->where('contents.data.0.media_count', 1));
        $this->get('/admin/dashboard')->assertInertia(fn (Assert $page) => $page->where('stats.contents_count', 1)->where('stats.media_count', 1));
        $this->delete('/admin/media/'.$asset->id)->assertSessionHas('error');
        $this->actingAs($outsider)->get('/admin/contents/'.$content->id.'/edit')->assertNotFound();
        $this->get('/admin/media/'.$asset->id.'/file')->assertNotFound();
        $this->get('/admin/contents')->assertInertia(fn (Assert $page) => $page->where('contents.total', 0));
        $this->delete('/admin/media/'.$asset->id)->assertNotFound();
        $this->actingAs($editor)->put('/admin/contents/'.$content->id, [...$payload, 'brand_id' => $secondBrand->id, 'media_ids' => []])->assertSessionHasErrors('brand_id');
        $this->put('/admin/contents/'.$content->id, [...$payload, 'status' => 'archived', 'publications' => [$payload['publications'][0]]])->assertRedirect();
        $this->assertSame('archived', $content->fresh()->status);
        $this->assertCount(1, $content->fresh()->publications);
        $this->delete('/admin/contents/'.$content->id)->assertRedirect();
        $this->assertModelMissing($content);
        Storage::disk('local')->assertExists($asset->path);
        $this->delete('/admin/media/'.$asset->id)->assertRedirect();
        $this->assertModelMissing($asset);
        Storage::disk('local')->assertMissing($asset->path);
    }
}