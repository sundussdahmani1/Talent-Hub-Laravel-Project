<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'inertia';

    public function handle(Request $request, \Closure $next): Response
    {
        $response = parent::handle($request, $next);
        if (! $request->user() || ! $request->routeIs(
            'dashboard', 'offers.*', 'applications.*', 'candidates.*', 'interviews.*',
            'tests.*', 'scorecards.*', 'templates.*', 'lists.*', 'fairness.*',
            'profile.*', 'workspaces.*', 'settings.*', 'skills.*', 'billing.*',
            'team.*', 'audit.*', 'admin.*'
        ) || $response->getStatusCode() !== 200) {
            return $response;
        }

        $html = $response->getContent();
        if (! is_string($html) || ! str_contains($html, '<main')) {
            return $response;
        }

        preg_match('/<main\b[^>]*>(.*?)<\/main>/si', $html, $main);
        preg_match('/<title>(.*?)<\/title>/si', $html, $title);
        if (empty($main[1])) {
            return $response;
        }

        return Inertia::render('ServerPage', [
            'content' => $main[1],
            'title' => trim(strip_tags($title[1] ?? 'TalentHub')),
            'active' => (string) ($request->route()?->getName() ?? ''),
        ])->toResponse($request);
    }

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => ['user' => fn () => $request->user()?->only(['id', 'name', 'email', 'role'])],
            'company' => fn () => app()->bound('company') ? ['name' => app('company')->name, 'type' => app('company')->type] : null,
            'csrf_token' => csrf_token(),
            'locale' => app()->getLocale(),
            'flash' => [
                'ok' => fn () => $request->session()->get('ok'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ]);
    }
}
