<?php

namespace App\Http\Middleware;

use App\Services\PortalNotificationService;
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
            'appName' => config('app.name'),
            'branding' => [
                'name' => config('erp.company.name', config('app.name')),
                'tagline' => config('erp.company.tagline'),
                'logo_url' => config('erp.company.logo') ? asset(config('erp.company.logo')) : null,
                'sidebar_logo_url' => file_exists(public_path('branding/infinity-4tech-logo-sidebar-clean.png'))
                    ? asset('branding/infinity-4tech-logo-sidebar-clean.png')
                    : (file_exists(public_path('branding/infinity-4tech-logo-sidebar.png'))
                        ? asset('branding/infinity-4tech-logo-sidebar.png')
                        : (config('erp.company.logo') ? asset(config('erp.company.logo')) : null)),
            ],
            'settings' => [
                'locale' => app()->getLocale(),
                'direction' => app()->getLocale() === 'ar' ? 'rtl' : 'ltr',
            ],
            'auth' => [
                'user' => fn () => $request->user()
                    ? [
                        'id' => $request->user()->id,
                        'name' => $request->user()->name,
                        'email' => $request->user()->email,
                        'role' => $request->user()->role,
                        'client_id' => $request->user()->client_id,
                        'client_logo_url' => $request->user()->client?->logoUrl(),
                    ]
                    : null,
                'notifications' => fn () => $request->user()
                    ? app(PortalNotificationService::class)->summaryFor($request->user(), 8)
                    : [
                        'items' => [],
                        'unread_count' => 0,
                        'sound_url' => asset('audio/universfield-new-notification.mp3'),
                    ],
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
