<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly AuditTrailService $auditTrail,
    ) {}

    /**
     * Display the unified login portal.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        try {
            $request->authenticate();
        } catch (ValidationException $exception) {
            $emailErrors = $exception->errors()['email'] ?? [];
            $firstMessage = (string) ($emailErrors[0] ?? '');

            if (str_contains(strtolower($firstMessage), 'deactivated')) {
                $blockedUser = User::query()
                    ->where('email', $request->string('email')->toString())
                    ->first();

                if ($blockedUser !== null && ! $blockedUser->is_active) {
                    $this->auditTrail->record(
                        actor: $blockedUser,
                        action: 'auth.login_blocked_inactive',
                        auditable: $blockedUser,
                        projectId: null,
                        oldValues: null,
                        newValues: ['email' => $blockedUser->email],
                        request: $request,
                    );
                }
            }

            throw $exception;
        }

        $request->session()->regenerate();

        $user = $request->user();
        if ($user !== null) {
            $this->auditTrail->record(
                actor: $user,
                action: 'auth.login',
                auditable: $user,
                projectId: null,
                oldValues: null,
                newValues: ['email' => $user->email],
                request: $request,
            );
        }

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $this->auditTrail->record(
                actor: $user,
                action: 'auth.logout',
                auditable: $user,
                projectId: null,
                oldValues: null,
                newValues: ['email' => $user->email],
                request: $request,
            );
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
