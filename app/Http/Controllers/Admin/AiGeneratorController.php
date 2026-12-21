<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Content;
use App\Models\SocialAccount;
use App\Services\AiContentGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use RuntimeException;

class AiGeneratorController extends Controller
{
    public function index(Request $request, AiContentGenerator $generator)
    {
        $orgId = $request->user()->organization_id;

        return Inertia::render('Admin/AiGenerator/Index', [
            'brands' => $request->user()->organization->brands()->orderBy('name')->get([
                'id', 'name', 'tone_of_voice', 'target_audience', 'content_pillars', 'default_hashtags', 'default_cta',
            ]),
            'providers' => $generator->availableProviders($orgId),
            'platforms' => SocialAccount::PLATFORMS,
        ]);
    }

    public function generate(Request $request, AiContentGenerator $generator): JsonResponse
    {
        $orgId = $request->user()->organization_id;

        $data = $request->validate([
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')->where('organization_id', $orgId)],
            'provider' => ['required', Rule::in(AiContentGenerator::AI_PROVIDERS)],
            'topic' => 'required|string|max:255',
            'product' => 'nullable|string|max:255',
            'objective' => 'nullable|string|max:255',
            'pillar' => 'nullable|string|max:255',
            'language' => ['required', Rule::in(['id', 'en'])],
            'tone' => 'nullable|string|max:1000',
            'platforms' => 'required|array|min:1|max:6',
            'platforms.*' => ['required', 'distinct', Rule::in(array_keys(SocialAccount::PLATFORMS))],
            'notes' => 'nullable|string|max:2000',
        ]);

        $brand = Brand::where('organization_id', $orgId)->findOrFail($data['brand_id']);

        try {
            $result = $generator->generate($orgId, $brand, $data);

            return response()->json(['generated' => $result]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function saveDraft(Request $request)
    {
        $orgId = $request->user()->organization_id;

        $data = $request->validate([
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')->where('organization_id', $orgId)],
            'title' => 'required|string|max:180',
            'topic' => 'nullable|string|max:255',
            'product' => 'nullable|string|max:255',
            'objective' => 'nullable|string|max:255',
            'pillar' => 'nullable|string|max:255',
            'language' => 'required|string|max:30',
            'tone' => 'nullable|string|max:2000',
            'hook' => 'nullable|string|max:2000',
            'caption' => 'nullable|string|max:20000',
            'hashtags' => 'present|array|max:50',
            'hashtags.*' => 'required|string|max:100',
            'cta' => 'nullable|string|max:1000',
            'image_prompt' => 'nullable|string|max:10000',
            'video_script' => 'nullable|string|max:20000',
            'publications' => 'present|array|max:6',
            'publications.*.platform' => ['required', 'distinct', Rule::in(array_keys(SocialAccount::PLATFORMS))],
            'publications.*.caption' => 'nullable|string|max:20000',
            'publications.*.hashtags' => 'present|array|max:50',
            'publications.*.hashtags.*' => 'required|string|max:100',
            'publications.*.cta' => 'nullable|string|max:1000',
        ]);

        $content = DB::transaction(function () use ($request, $data) {
            $content = new Content;
            $content->brand_id = $data['brand_id'];
            $content->owner_id = $request->user()->id;
            $content->status = 'draft';
            $content->fill($data)->saveOrFail();

            foreach ($data['publications'] as $publication) {
                $content->publications()->create([
                    'platform' => $publication['platform'],
                    'caption' => $publication['caption'] ?? null,
                    'hashtags' => $publication['hashtags'],
                    'cta' => $publication['cta'] ?? null,
                    'publish_status' => 'draft',
                ]);
            }

            return $content;
        });

        return redirect()->route('admin.contents.edit', $content)
            ->with('success', 'Hasil AI disimpan sebagai draft konten.');
    }
}
