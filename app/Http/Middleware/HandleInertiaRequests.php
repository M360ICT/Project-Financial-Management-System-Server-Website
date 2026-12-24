<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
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
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role instanceof UserRole ? $user->role->value : (string) $user->role,
                    'role_label' => $user->role instanceof UserRole ? $user->role->label() : ucfirst((string) $user->role),
                    'is_active' => (bool) $user->is_active,
                    'designation' => $user->designation,
                    'phone' => $user->phone,
                ] : null,
            ],
            'portal' => [
                'name' => config('portal.name'),
                'short_name' => config('portal.short_name'),
                'version' => config('portal.version'),
                'phase' => config('portal.phase'),
                'release_date' => config('portal.release_date'),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'notifications' => fn () => $this->resolveNotifications($user),
        ];
    }

    /**
     * Safely resolve database notifications, falling back cleanly before Milestone 2 migrations run.
     *
     * @return array{unread_count: int, recent: list<array<string, mixed>>}|null
     */
    protected function resolveNotifications(mixed $user): ?array
    {
        if (! $user) {
            return null;
        }

        try {
            if (! Schema::hasTable('notifications')) {
                return [
                    'unread_count' => 0,
                    'recent' => [],
                ];
            }

            return [
                'unread_count' => $user->unreadNotifications()->count(),
                'recent' => $user->notifications()
                    ->latest()
                    ->limit(8)
                    ->get()
                    ->map(fn ($notification): array => [
                        'id' => $notification->id,
                        'type' => class_basename($notification->type),
                        'data' => $notification->data,
                        'read_at' => $notification->read_at?->toIso8601String(),
                        'created_at' => $notification->created_at?->diffForHumans(),
                    ])
                    ->values()
                    ->all(),
            ];
        } catch (\Throwable) {
            return [
                'unread_count' => 0,
                'recent' => [],
            ];
        }
    }
}
