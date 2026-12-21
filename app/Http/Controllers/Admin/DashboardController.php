<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\SocialAccount;
use App\Models\Content;
use App\Models\MediaAsset;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    /**
     * Display the admin dashboard home.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $organization = $user->organization;
        $canContent = $organization && $user->can('manage contents');
        $canMedia = $organization && $user->can('manage media');

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'brands_count' => $organization && $user->can('manage brands') ? $organization->brands()->count() : null,
                'social_accounts_count' => $organization && $user->can('manage social accounts') ? SocialAccount::whereHas('brand', fn ($query) => $query->where('organization_id', $organization->id))->count() : null,
                'contents_count' => $canContent ? Content::forOrganization($organization->id)->count() : null,
                'drafts_count' => $canContent ? Content::forOrganization($organization->id)->where('status', 'draft')->count() : null,
                'media_count' => $canMedia ? MediaAsset::forOrganization($organization->id)->count() : null,
                'users_count' => $user->can('manage users') ? User::count() : null,
                'pages_count' => $user->can('manage pages') ? Page::count() : null,
                'posts_count' => $user->can('manage posts') ? Post::count() : null,
                'settings_count' => $user->can('manage settings') ? Setting::count() : null,
            ],
            'brands' => $organization && $user->can('manage brands') ? $organization->brands()->withCount('socialAccounts')->orderBy('name')->get(['id', 'name', 'website']) : [],
            'recent_contents' => $canContent ? Content::forOrganization($organization->id)->with('brand:id,name')->latest('updated_at')->take(5)->get(['id', 'brand_id', 'title', 'status', 'updated_at']) : [],
            'recent_posts' => $user->can('manage posts') ? Post::with('category')->latest()->take(5)->get() : [],
        ]);
    }
}
