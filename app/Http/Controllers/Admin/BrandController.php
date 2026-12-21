<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Throwable;

class BrandController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Admin/Brands/Index', [
            'brands' => $request->user()->organization->brands()->withCount('socialAccounts')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/Brands/Edit');
    }

    public function edit(Request $request, Brand $brand)
    {
        $this->checkOwner($request, $brand);

        return Inertia::render('Admin/Brands/Edit', [
            'brand' => $brand,
            'logoUrl' => $brand->logo_path ? route('admin.brands.logo', $brand) : null,
        ]);
    }

    public function store(Request $request)
    {
        $this->save($request, $request->user()->organization->brands()->make());

        return redirect()->route('admin.brands.index')->with('success', 'Brand berhasil ditambahkan.');
    }

    public function update(Request $request, Brand $brand)
    {
        $this->checkOwner($request, $brand);
        $this->save($request, $brand);

        return redirect()->route('admin.brands.index')->with('success', 'Brand berhasil diperbarui.');
    }

    public function logo(Request $request, Brand $brand)
    {
        $this->checkOwner($request, $brand);
        abort_unless($brand->logo_path && Storage::disk('local')->exists($brand->logo_path), 404);

        return Storage::disk('local')->response($brand->logo_path);
    }

    public function destroy(Request $request, Brand $brand)
    {
        $this->checkOwner($request, $brand);
        if ($brand->socialAccounts()->exists()) {
            return back()->with('error', 'Hapus akun sosial terkait sebelum menghapus brand.');
        }
        if ($brand->contents()->exists() || $brand->mediaAssets()->exists()) {
            return back()->with('error', 'Brand masih memiliki konten atau media. Hapus data terkait terlebih dahulu.');
        }

        $brand->delete();
        if ($brand->logo_path) {
            Storage::disk('local')->delete($brand->logo_path);
        }

        return back()->with('success', 'Brand berhasil dihapus.');
    }

    private function checkOwner(Request $request, Brand $brand): void
    {
        abort_unless($brand->organization_id === $request->user()->organization_id, 404);
    }

    private function save(Request $request, Brand $brand): void
    {
        $request->validate(['slug' => 'required|string|max:120']);
        $request->merge([
            'slug' => Str::slug((string) $request->input('slug')),
            'colors' => $request->input('colors', []),
            'content_pillars' => $request->input('content_pillars', []),
            'default_hashtags' => $request->input('default_hashtags', []),
        ]);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => ['required', 'string', 'max:120', Rule::unique('brands')->where('organization_id', $brand->organization_id)->ignore($brand->id)],
            'description' => 'nullable|string|max:4000',
            'website' => 'nullable|url:http,https|max:500',
            'colors' => 'nullable|array|max:8',
            'colors.*' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tone_of_voice' => 'nullable|string|max:2000',
            'target_audience' => 'nullable|string|max:4000',
            'content_pillars' => 'nullable|array|max:30',
            'content_pillars.*' => 'required|string|max:120',
            'default_hashtags' => 'nullable|array|max:50',
            'default_hashtags.*' => 'required|string|max:100',
            'default_cta' => 'nullable|string|max:1000',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048|dimensions:max_width=4096,max_height=4096',
        ]);

        unset($data['logo']);
        $oldPath = $brand->logo_path;
        $newPath = null;
        if ($request->hasFile('logo')) {
            $newPath = $request->file('logo')->store('brand-logos/'.$brand->organization_id, 'local');
            abort_unless($newPath, 500, 'Logo gagal disimpan.');
            $data['logo_path'] = $newPath;
        }

        try {
            $brand->fill($data)->saveOrFail();
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }
            throw $exception;
        }

        if ($newPath && $oldPath) {
            Storage::disk('local')->delete($oldPath);
        }
    }
}