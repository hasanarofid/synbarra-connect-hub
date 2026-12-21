<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentPublication;
use App\Models\SocialAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CalendarController extends Controller
{
    public function index(Request $request)
    {
        $orgId = $request->user()->organization_id;

        $filters = $request->validate([
            'month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'brand' => 'nullable|integer',
            'platform' => ['nullable', Rule::in(array_keys(SocialAccount::PLATFORMS))],
        ]);

        $monthStr = $filters['month'] ?? now()->format('Y-m');
        $monthStart = Carbon::createFromFormat('Y-m', $monthStr)->startOfMonth();
        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthStart->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $baseQuery = ContentPublication::forOrganization($orgId)
            ->with([
                'content:id,brand_id,title,status',
                'content.brand:id,name',
                'socialAccount:id,brand_id,platform,account_name,handle',
            ])
            ->when($filters['brand'] ?? null, fn ($q, $brand) => $q->whereHas('content', fn ($c) => $c->where('brand_id', $brand)))
            ->when($filters['platform'] ?? null, fn ($q, $platform) => $q->where('platform', $platform));

        $scheduled = (clone $baseQuery)
            ->whereNotNull('scheduled_at')
            ->whereBetween('scheduled_at', [$gridStart->copy()->startOfDay(), $gridEnd->copy()->endOfDay()])
            ->orderBy('scheduled_at')
            ->get();

        $unscheduled = (clone $baseQuery)
            ->whereNull('scheduled_at')
            ->latest('updated_at')
            ->limit(40)
            ->get();

        return Inertia::render('Admin/Calendar/Index', [
            'month' => $monthStr,
            'scheduled' => $scheduled,
            'unscheduled' => $unscheduled,
            'brands' => $request->user()->organization->brands()->orderBy('name')->get(['id', 'name']),
            'socialAccounts' => SocialAccount::whereHas('brand', fn ($b) => $b->where('organization_id', $orgId))
                ->where('is_active', true)
                ->orderBy('account_name')
                ->get(['id', 'brand_id', 'platform', 'account_name', 'handle']),
            'platforms' => SocialAccount::PLATFORMS,
            'publishStatuses' => ContentPublication::PUBLISH_STATUSES,
            'filters' => [
                'month' => $monthStr,
                'brand' => $filters['brand'] ?? '',
                'platform' => $filters['platform'] ?? '',
            ],
        ]);
    }

    public function updatePublication(Request $request, ContentPublication $publication)
    {
        $orgId = $request->user()->organization_id;
        $publication->load('content.brand');
        abort_unless($publication->content->brand->organization_id === $orgId, 404);

        $brandId = $publication->content->brand_id;

        $data = $request->validate([
            'scheduled_at' => 'nullable|date',
            'social_account_id' => [
                'nullable',
                'integer',
                Rule::exists('social_accounts', 'id')
                    ->where('brand_id', $brandId)
                    ->where('platform', $publication->platform),
            ],
            'publish_status' => ['required', Rule::in(['draft', 'scheduled'])],
        ]);

        if ($data['publish_status'] === 'scheduled' && empty($data['scheduled_at'])) {
            return back()->withErrors(['scheduled_at' => 'Tanggal & jam jadwal wajib diisi untuk status Scheduled.']);
        }

        $publication->update([
            'scheduled_at' => $data['scheduled_at'] ?: null,
            'social_account_id' => $data['social_account_id'] ?: null,
            'publish_status' => empty($data['scheduled_at']) ? 'draft' : $data['publish_status'],
        ]);

        return back()->with('success', 'Jadwal publikasi berhasil diperbarui.');
    }
}
