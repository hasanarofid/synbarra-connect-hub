<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
                'can' => [
                    'workspace' => $request->user()?->can('access workspace') ?? false,
                    'pages' => $request->user()?->can('manage pages') ?? false,
                    'posts' => $request->user()?->can('manage posts') ?? false,
                    'settings' => $request->user()?->can('manage settings') ?? false,
                    'brands' => $request->user()?->can('access marketing') && $request->user()->can('manage brands'),
                    'socialAccounts' => $request->user()?->can('access marketing') && $request->user()->can('manage social accounts'),
                    'contents' => $request->user()?->can('access marketing') && $request->user()->can('manage contents'),
                    'media' => $request->user()?->can('access marketing') && $request->user()->can('manage media'),
                    'integrations' => $request->user()?->can('access marketing') && $request->user()->can('manage integrations'),
                ],
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
