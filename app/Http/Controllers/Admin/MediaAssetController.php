<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Throwable;

class MediaAssetController extends Controller
{
    private const TYPES = ['image/png', 'image/jpeg', 'image/webp', 'video/mp4', 'application/pdf'];

    public function index(Request $request)
    {
        $filters = $request->validate(['search' => 'nullable|string|max:150', 'brand' => 'nullable|integer', 'type' => ['nullable', Rule::in(['image', 'video', 'pdf'])]]);
        $query = MediaAsset::forOrganization($request->user()->organization_id)->with(['brand:id,name', 'contents:id,title'])->withCount('contents');

        return Inertia::render('Admin/Media/Index', [
            'assets' => $query->when($filters['search'] ?? null, fn ($q, $search) => $q->where(fn ($s) => $s->where('name', 'like', '%'.$search.'%')->orWhere('original_name', 'like', '%'.$search.'%')->orWhere('tags', 'like', '%'.$search.'%')))
                ->when($filters['brand'] ?? null, fn ($q, $brand) => $q->where('brand_id', $brand))
                ->when($filters['type'] ?? null, fn ($q, $type) => $type === 'pdf' ? $q->where('mime_type', 'application/pdf') : $q->where('mime_type', 'like', $type.'/%'))
                ->latest()->paginate(12)->withQueryString(),
            'brands' => $request->user()->organization->brands()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
            'uploadLimit' => $this->uploadLimit(),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['tags' => $request->input('tags', [])]);
        $data = $request->validate([
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')->where('organization_id', $request->user()->organization_id)],
            'name' => 'required|string|max:150', 'tags' => 'nullable|array|max:30', 'tags.*' => 'required|string|max:80',
            'file' => ['required', 'file', 'max:51200', 'mimetypes:'.implode(',', self::TYPES)],
        ]);
        $file = $request->file('file');
        $mime = $file->getMimeType();
        $dimensions = str_starts_with($mime, 'image/') ? getimagesize($file->getPathname()) : null;
        if (str_starts_with($mime, 'image/') && !$dimensions) {
            throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'File gambar tidak valid.']);
        }
        $path = $file->store('media/'.$request->user()->organization_id, 'local');
        abort_unless($path, 500, 'File gagal disimpan.');

        try {
            $asset = new MediaAsset;
            $asset->forceFill([
                'brand_id' => $data['brand_id'], 'uploaded_by' => $request->user()->id, 'path' => $path,
                'name' => $data['name'], 'original_name' => mb_substr($file->getClientOriginalName(), 0, 255), 'mime_type' => $mime,
                'size_bytes' => $file->getSize(), 'width' => $dimensions[0] ?? null, 'height' => $dimensions[1] ?? null, 'tags' => $data['tags'] ?? [],
            ])->saveOrFail();
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('success', 'Media berhasil diunggah.');
    }

    public function update(Request $request, MediaAsset $media)
    {
        $this->checkOwner($request, $media);
        $media->update($request->validate(['name' => 'required|string|max:150', 'tags' => 'present|array|max:30', 'tags.*' => 'required|string|max:80']));

        return back()->with('success', 'Informasi media diperbarui.');
    }

    public function file(Request $request, MediaAsset $media)
    {
        $this->checkOwner($request, $media);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($media->path), 404);
        $headers = ['Content-Type' => $media->mime_type, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'Content-Security-Policy' => 'sandbox'];

        if ($request->boolean('download')) {
            $name = preg_replace('/[\x00-\x1f\x7f\/\\\\]/', '_', $media->original_name);
            return response()->download($disk->path($media->path), $name, $headers);
        }

        return response()->file($disk->path($media->path), $headers);
    }

    public function destroy(Request $request, MediaAsset $media)
    {
        $this->checkOwner($request, $media);
        if ($media->contents()->exists()) {
            return back()->with('error', 'Media masih digunakan oleh konten. Lepaskan dari konten terlebih dahulu.');
        }
        $media->delete();
        if (!Storage::disk('local')->delete($media->path)) {
            report(new \RuntimeException('Media cleanup failed for asset '.$media->id));
        }

        return back()->with('success', 'Media berhasil dihapus.');
    }

    private function checkOwner(Request $request, MediaAsset $media): void
    {
        abort_unless($media->brand->organization_id === $request->user()->organization_id, 404);
    }

    private function uploadLimit(): int
    {
        $postLimit = ini_parse_quantity(ini_get('post_max_size'));

        return min(50 * 1024 * 1024, ini_parse_quantity(ini_get('upload_max_filesize')), $postLimit > 0 ? max(0, $postLimit - 65536) : PHP_INT_MAX);
    }
}