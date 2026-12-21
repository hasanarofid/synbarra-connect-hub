<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProviderCredential;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class IntegrationController extends Controller
{
    public function index(Request $request)
    {
        $saved = ProviderCredential::where('organization_id', $request->user()->organization_id)->get()->keyBy('provider');

        return Inertia::render('Admin/Integrations/Index', [
            'providers' => collect(ProviderCredential::PROVIDERS)->map(function ($definition, $key) use ($saved) {
                $credential = $saved->get($key);

                return [
                    ...$definition, 'key' => $key, 'client_id' => $credential?->client_id, 'model' => $credential?->model,
                    'configured' => $credential !== null, 'updated_at' => $credential?->updated_at,
                ];
            })->values(),
        ]);
    }

    public function update(Request $request, string $provider)
    {
        $definition = ProviderCredential::PROVIDERS[$provider] ?? abort(404);
        $credential = ProviderCredential::where('organization_id', $request->user()->organization_id)->where('provider', $provider)->first();
        $oauth = $definition['type'] === 'oauth';
        $data = $request->validate($oauth ? [
            'client_id' => 'required|string|max:500',
            'client_secret' => [Rule::requiredIf(!$credential || $credential->client_id !== $request->input('client_id')), 'nullable', 'string', 'max:4000'],
        ] : [
            'api_key' => ($credential ? 'nullable' : 'required').'|string|max:4000',
            'model' => 'required|string|max:150',
        ]);

        if (!$credential) {
            $credential = new ProviderCredential;
            $credential->organization_id = $request->user()->organization_id;
            $credential->provider = $provider;
        }

        // A blank secret on edit retains the existing credential; it is never sent back to the browser.
        $credential->fill(array_filter($data, fn ($value) => $value !== null && $value !== ''))->saveOrFail();

        return back()->with('success', 'Credential disimpan secara terenkripsi. Belum diverifikasi oleh provider.');
    }

    public function destroy(Request $request, string $provider)
    {
        abort_unless(isset(ProviderCredential::PROVIDERS[$provider]), 404);
        ProviderCredential::where('organization_id', $request->user()->organization_id)->where('provider', $provider)->delete();

        return back()->with('success', 'Credential lokal dihapus. Cabut akses di portal provider jika diperlukan.');
    }
}