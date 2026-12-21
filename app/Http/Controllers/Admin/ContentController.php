<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\MediaAsset;
use App\Models\SocialAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ContentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['search' => 'nullable|string|max:180', 'brand' => 'nullable|integer', 'status' => ['nullable', Rule::in(array_keys(Content::STATUSES))], 'platform' => ['nullable', Rule::in(array_keys(SocialAccount::PLATFORMS))]]);
        $query = Content::forOrganization($request->user()->organization_id)->select(['id', 'brand_id', 'owner_id', 'title', 'status', 'updated_at'])->with(['brand:id,name', 'owner:id,name', 'publications:id,content_id,platform'])->withCount('media');

        return Inertia::render('Admin/Contents/Index', [
            'contents' => $query->when($filters['search'] ?? null, fn ($q, $search) => $q->where('title', 'like', '%'.$search.'%'))
                ->when($filters['brand'] ?? null, fn ($q, $brand) => $q->where('brand_id', $brand))
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->when($filters['platform'] ?? null, fn ($q, $platform) => $q->whereHas('publications', fn ($p) => $p->where('platform', $platform)))
                ->latest('updated_at')->paginate(15)->withQueryString(),
            'filters' => $filters,
            'brands' => $request->user()->organization->brands()->orderBy('name')->get(['id', 'name']),
            'statuses' => Content::STATUSES,
            'platforms' => SocialAccount::PLATFORMS,
        ]);
    }

    public function create(Request $request)
    {
        return $this->editor($request);
    }

    public function edit(Request $request, Content $content)
    {
        $this->checkOwner($request, $content);

        return $this->editor($request, $content);
    }

    public function store(Request $request)
    {
        $content = new Content;
        $content->owner_id = $request->user()->id;
        $this->save($request, $content);

        return redirect()->route('admin.contents.index')->with('success', 'Konten berhasil disimpan.');
    }

    public function update(Request $request, Content $content)
    {
        $this->checkOwner($request, $content);
        $this->save($request, $content);

        return back()->with('success', 'Konten berhasil diperbarui.');
    }

    public function destroy(Request $request, Content $content)
    {
        $this->checkOwner($request, $content);
        $content->delete();

        return redirect()->route('admin.contents.index')->with('success', 'Konten dihapus. Aset di library tetap tersedia.');
    }

    public function duplicate(Request $request, Content $content)
    {
        $this->checkOwner($request, $content);
        $content->load(['publications', 'media']);

        $copy = DB::transaction(function () use ($request, $content) {
            $suffix = ' (Salinan)';
            $baseTitle = mb_substr($content->title, 0, 180 - mb_strlen($suffix));

            $clone = $content->replicate(['owner_id', 'status']);
            $clone->owner_id = $request->user()->id;
            $clone->status = 'draft';
            $clone->title = $baseTitle.$suffix;
            $clone->saveOrFail();

            foreach ($content->publications as $pub) {
                $clone->publications()->create([
                    'platform' => $pub->platform,
                    'social_account_id' => $pub->social_account_id,
                    'caption' => $pub->caption,
                    'hashtags' => $pub->hashtags ?? [],
                    'cta' => $pub->cta,
                    'scheduled_at' => null,
                    'publish_status' => 'draft',
                ]);
            }

            $pivot = [];
            foreach ($content->media as $index => $asset) {
                $pivot[$asset->id] = ['sort_order' => $asset->pivot->sort_order ?? $index];
            }
            $clone->media()->sync($pivot);

            return $clone;
        });

        return redirect()->route('admin.contents.edit', $copy)->with('success', 'Konten berhasil diduplikasi sebagai draft baru.');
    }

    private function editor(Request $request, ?Content $content = null)
    {
        return Inertia::render('Admin/Contents/Edit', [
            'content' => $content?->load(['publications', 'media:id,brand_id,name,mime_type']),
            'brands' => $request->user()->organization->brands()->orderBy('name')->get(['id', 'name', 'content_pillars', 'default_hashtags', 'default_cta', 'tone_of_voice']),
            'assets' => MediaAsset::forOrganization($request->user()->organization_id)->orderBy('name')->get(['id', 'brand_id', 'name', 'mime_type']),
            'platforms' => SocialAccount::PLATFORMS,
            'statuses' => Content::STATUSES,
        ]);
    }

    private function checkOwner(Request $request, Content $content): void
    {
        abort_unless($content->brand->organization_id === $request->user()->organization_id, 404);
    }

    private function save(Request $request, Content $content): void
    {
        $data = $request->validate([
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')->where('organization_id', $request->user()->organization_id)],
            'title' => 'required|string|max:180', 'topic' => 'nullable|string|max:255', 'product' => 'nullable|string|max:255',
            'objective' => 'nullable|string|max:255', 'pillar' => 'nullable|string|max:255', 'language' => 'required|string|max:30',
            'tone' => 'nullable|string|max:2000', 'status' => ['required', Rule::in(array_keys(Content::STATUSES))],
            'hook' => 'nullable|string|max:2000', 'caption' => 'nullable|string|max:20000', 'cta' => 'nullable|string|max:1000',
            'image_prompt' => 'nullable|string|max:10000', 'video_script' => 'nullable|string|max:20000',
            'hashtags' => 'present|array|max:50', 'hashtags.*' => 'required|string|max:100',
            'media_ids' => 'present|array|max:30',
            'media_ids.*' => ['integer', 'distinct', Rule::exists('media_assets', 'id')->where('brand_id', $request->integer('brand_id'))],
            'publications' => 'present|array|max:6',
            'publications.*.platform' => ['required', 'distinct', Rule::in(array_keys(SocialAccount::PLATFORMS))],
            'publications.*.caption' => 'nullable|string|max:20000',
            'publications.*.hashtags' => 'present|array|max:50', 'publications.*.hashtags.*' => 'required|string|max:100',
            'publications.*.cta' => 'nullable|string|max:1000',
        ]);

        // ponytail: brand stays fixed after creation; moving content across brands requires explicit asset/identity remapping.
        if ($content->exists && $content->brand_id !== (int) $data['brand_id']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['brand_id' => 'Brand konten yang sudah disimpan tidak dapat diganti.']);
        }

        DB::transaction(function () use ($content, $data) {
            $content->brand_id = $data['brand_id'];
            $content->fill($data)->saveOrFail();
            $platforms = array_column($data['publications'], 'platform');
            $content->publications()->whereNotIn('platform', $platforms)->delete();
            foreach ($data['publications'] as $publication) {
                $content->publications()->updateOrCreate(['platform' => $publication['platform']], [
                    'caption' => $publication['caption'] ?? null, 'hashtags' => $publication['hashtags'], 'cta' => $publication['cta'] ?? null,
                ]);
            }
            $pivot = [];
            foreach ($data['media_ids'] as $index => $id) {
                $pivot[$id] = ['sort_order' => $index];
            }
            $content->media()->sync($pivot);
        });
    }
}