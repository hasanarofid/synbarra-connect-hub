<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Content;
use App\Models\ContentPublication;
use App\Models\Organization;
use App\Models\ProviderCredential;
use App\Models\SocialAccount;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class Phase13AiAndCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_generator_uses_db_credentials_handles_errors_and_saves_draft(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $org = Organization::where('slug', 'synbarra')->firstOrFail();
        $editor = User::factory()->create(['organization_id' => $org->id])->assignRole('editor');
        $client = User::factory()->create(['organization_id' => $org->id])->assignRole('client');
        $brand = $org->brands()->create(['name' => 'Synbarra', 'slug' => 'synbarra', 'tone_of_voice' => 'Profesional']);

        $this->actingAs($client)->get('/admin/ai-generator')->assertForbidden();

        // Missing credential returns 422 cleanly
        $this->actingAs($editor)->postJson('/admin/ai-generator/generate', [
            'brand_id' => $brand->id,
            'provider' => 'gemini',
            'topic' => 'Otomasi Invoice',
            'language' => 'id',
            'platforms' => ['instagram', 'linkedin'],
        ])->assertStatus(422);

        $cred = new ProviderCredential;
        $cred->organization_id = $org->id;
        $cred->provider = 'gemini';
        $cred->api_key = 'fake-gemini-key';
        $cred->model = 'gemini-2.5-flash';
        $cred->save();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'title' => 'Tips Invoice Otomatis',
                                'hook' => 'Masih buat invoice manual?',
                                'caption' => 'Gunakan InvoiceRapi untuk kirim tagihan otomatis.',
                                'hashtags' => ['#invoicerapi', '#umkm'],
                                'cta' => 'Coba sekarang',
                                'image_prompt' => 'Minimalist fintech dashboard mockup',
                                'video_script' => 'Hook - Demo - CTA',
                                'variants' => [
                                    'instagram' => ['caption' => 'IG Caption', 'hashtags' => ['#ig'], 'cta' => 'Klik bio'],
                                    'linkedin' => ['caption' => 'LI Caption', 'hashtags' => ['#b2b'], 'cta' => 'Pelajari'],
                                ],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $res = $this->actingAs($editor)->postJson('/admin/ai-generator/generate', [
            'brand_id' => $brand->id,
            'provider' => 'gemini',
            'topic' => 'Otomasi Invoice',
            'language' => 'id',
            'platforms' => ['instagram', 'linkedin'],
        ])->assertOk();

        $res->assertJsonPath('generated.title', 'Tips Invoice Otomatis')
            ->assertJsonPath('generated.variants.instagram.caption', 'IG Caption')
            ->assertJsonPath('generated.variants.linkedin.cta', 'Pelajari');

        // Save draft atomically
        $this->actingAs($editor)->post('/admin/ai-generator/save-draft', [
            'brand_id' => $brand->id,
            'title' => 'Tips Invoice Otomatis',
            'language' => 'id',
            'hook' => 'Masih buat invoice manual?',
            'caption' => 'Gunakan InvoiceRapi.',
            'hashtags' => ['#invoicerapi'],
            'cta' => 'Coba sekarang',
            'publications' => [
                ['platform' => 'instagram', 'caption' => 'IG Caption', 'hashtags' => ['#ig'], 'cta' => 'Klik bio'],
                ['platform' => 'linkedin', 'caption' => 'LI Caption', 'hashtags' => ['#b2b'], 'cta' => 'Pelajari'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('contents', ['title' => 'Tips Invoice Otomatis', 'status' => 'draft']);
        $this->assertDatabaseHas('content_publications', ['platform' => 'instagram', 'publish_status' => 'draft']);
    }

    public function test_calendar_scheduling_and_content_duplication_respect_scope(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $org = Organization::where('slug', 'synbarra')->firstOrFail();
        $otherOrg = Organization::create(['name' => 'Other', 'slug' => 'other']);
        $editor = User::factory()->create(['organization_id' => $org->id])->assignRole('editor');
        $otherEditor = User::factory()->create(['organization_id' => $otherOrg->id])->assignRole('editor');

        $brand = $org->brands()->create(['name' => 'Synbarra', 'slug' => 'synbarra']);
        $otherBrand = $org->brands()->create(['name' => 'InvoiceRapi', 'slug' => 'invoicerapi']);

        $igAccount = $brand->socialAccounts()->create(['platform' => 'instagram', 'account_name' => 'Synbarra IG', 'handle' => '@synbarra', 'is_active' => true]);
        $wrongBrandAccount = $otherBrand->socialAccounts()->create(['platform' => 'instagram', 'account_name' => 'Invoice IG', 'handle' => '@invoicerapi', 'is_active' => true]);

        $content = new Content(['title' => 'Launch Post', 'language' => 'id', 'status' => 'draft']);
        $content->brand_id = $brand->id;
        $content->owner_id = $editor->id;
        $content->save();

        $pub = $content->publications()->create([
            'platform' => 'instagram',
            'caption' => 'Halo',
            'hashtags' => ['#launch'],
            'publish_status' => 'draft',
        ]);

        $this->actingAs($editor)->get('/admin/calendar')
            ->assertInertia(fn (Assert $page) => $page->has('unscheduled', 1));

        // Cross-brand account rejected
        $this->actingAs($editor)->patch("/admin/calendar/publications/{$pub->id}", [
            'scheduled_at' => '2026-12-25T10:00',
            'social_account_id' => $wrongBrandAccount->id,
            'publish_status' => 'scheduled',
        ])->assertSessionHasErrors('social_account_id');

        // Valid schedule
        $this->actingAs($editor)->patch("/admin/calendar/publications/{$pub->id}", [
            'scheduled_at' => '2026-12-25T10:00',
            'social_account_id' => $igAccount->id,
            'publish_status' => 'scheduled',
        ])->assertRedirect();

        $pub->refresh();
        $this->assertSame('scheduled', $pub->publish_status);
        $this->assertSame($igAccount->id, $pub->social_account_id);
        $this->assertNotNull($pub->scheduled_at);

        // Cross-organization blocked
        $this->actingAs($otherEditor)->patch("/admin/calendar/publications/{$pub->id}", [
            'scheduled_at' => '2026-12-26T10:00',
            'publish_status' => 'scheduled',
        ])->assertNotFound();

        // Duplicate resets schedule & status
        $this->actingAs($editor)->post("/admin/contents/{$content->id}/duplicate")->assertRedirect();
        $copy = Content::where('title', 'Launch Post (Salinan)')->firstOrFail();
        $this->assertSame('draft', $copy->status);
        $copyPub = ContentPublication::where('content_id', $copy->id)->firstOrFail();
        $this->assertNull($copyPub->scheduled_at);
        $this->assertSame('draft', $copyPub->publish_status);
    }
}
