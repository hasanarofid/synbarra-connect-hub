<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SocialAccountController extends Controller
{
    public function index(Request $request)
    {
        $organizationId = $request->user()->organization_id;

        return Inertia::render('Admin/SocialAccounts/Index', [
            'accounts' => SocialAccount::whereHas('brand', fn ($query) => $query->where('organization_id', $organizationId))->with('brand:id,name')->orderBy('account_name')->get(),
            'brands' => $request->user()->organization->brands()->orderBy('name')->get(['id', 'name']),
            'platforms' => SocialAccount::PLATFORMS,
        ]);
    }

    public function store(Request $request)
    {
        SocialAccount::create($this->validated($request));

        return back()->with('success', 'Akun sosial berhasil ditambahkan.');
    }

    public function update(Request $request, SocialAccount $socialAccount)
    {
        $this->checkOwner($request, $socialAccount);
        $socialAccount->update($this->validated($request, $socialAccount));

        return back()->with('success', 'Akun sosial berhasil diperbarui.');
    }

    public function destroy(Request $request, SocialAccount $socialAccount)
    {
        $this->checkOwner($request, $socialAccount);
        $socialAccount->delete();

        return back()->with('success', 'Akun sosial berhasil dihapus.');
    }

    private function checkOwner(Request $request, SocialAccount $account): void
    {
        abort_unless($account->brand->organization_id === $request->user()->organization_id, 404);
    }

    private function validated(Request $request, ?SocialAccount $account = null): array
    {
        $request->validate(['handle' => 'required|string|max:150', 'platform' => ['required', Rule::in(array_keys(SocialAccount::PLATFORMS))]]);
        $request->merge(['handle' => ltrim(trim((string) $request->input('handle')), '@')]);

        return $request->validate([
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')->where('organization_id', $request->user()->organization_id)],
            'platform' => ['required', Rule::in(array_keys(SocialAccount::PLATFORMS))],
            'account_name' => 'required|string|max:120',
            'handle' => ['required', 'string', 'max:150', Rule::unique('social_accounts')->where('brand_id', $request->integer('brand_id'))->where('platform', $request->input('platform'))->ignore($account?->id)],
            'profile_url' => 'nullable|url:http,https|max:500',
            'is_active' => 'required|boolean',
        ]);
    }
}