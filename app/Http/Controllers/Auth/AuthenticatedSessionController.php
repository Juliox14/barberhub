<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Barbershop;
use App\Models\PushSubscription;
use App\Models\User;
use App\Support\AccountLoginGuard;
use App\Support\CustomerAccountVerification;
use App\Support\CustomerAuthContext;
use App\Support\CustomerDestination;
use App\Support\CustomerInvitationService;
use App\Support\SecurityAuditLogger;
use App\Support\SingleDeviceSession;
use App\Support\TenantDashboard;
use App\Support\TwoFactorAuthentication;
use App\Support\TwoFactorLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(Request $request): View
    {
        return view('auth.login', [
            'sessionNotice' => in_array($request->query('session'), ['revoked', 'expired'], true)
                ? $request->query('session')
                : null,
        ]);
    }

    public function createCustomer(Request $request, Barbershop $barbershop, CustomerAuthContext $contexts): Response
    {
        $contextToken = $request->query->has('context')
            ? $request->query('context')
            : $contexts->issue($barbershop, CustomerAuthContext::LOGIN);
        abort_unless(is_string($contextToken), 419);
        $contexts->requireToken($contextToken, $barbershop, [CustomerAuthContext::LOGIN]);

        return response()->view('customer-auth.login', [
            'barbershop' => $barbershop,
            'contextToken' => $contextToken,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function storeCustomer(LoginRequest $request, Barbershop $barbershop, CustomerAuthContext $contexts, CustomerInvitationService $invitations, SingleDeviceSession $sessions, SecurityAuditLogger $auditLogger, AccountLoginGuard $loginGuard): Response|View
    {
        $contextToken = $contexts->tokenFromRequest($request);
        abort_unless($contextToken !== null, 419);
        $contexts->requireToken($contextToken, $barbershop, [CustomerAuthContext::LOGIN]);
        $user = $request->authenticate($sessions, $auditLogger, $loginGuard);
        $contexts->bindUser($contextToken, $barbershop, $user);
        if (app(TwoFactorAuthentication::class)->enabled($user)) {
            app(TwoFactorLogin::class)->begin($request, $user);

            return redirect()->route('two-factor.challenge', ['context' => $contextToken]);
        }

        return $this->finishAuthentication($request, $user, $request->boolean('remember'), $invitations, $sessions, $loginGuard);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, CustomerInvitationService $invitations, SingleDeviceSession $sessions, SecurityAuditLogger $auditLogger, AccountLoginGuard $loginGuard): Response|View
    {
        $request->session()->forget([SingleDeviceSession::PENDING_KEY, TwoFactorLogin::PENDING_KEY, TwoFactorLogin::VERIFIED_KEY]);
        $user = $request->authenticate($sessions, $auditLogger, $loginGuard);
        if (app(TwoFactorAuthentication::class)->enabled($user)) {
            app(TwoFactorLogin::class)->begin($request, $user);

            return redirect()->route('two-factor.challenge');
        }

        return $this->finishAuthentication($request, $user, $request->boolean('remember'), $invitations, $sessions, $loginGuard);
    }

    public function finishAuthentication(Request $request, User $user, bool $remember, CustomerInvitationService $invitations, SingleDeviceSession $sessions, AccountLoginGuard $loginGuard): Response|View
    {
        return DB::transaction(function () use ($request, $user, $remember, $invitations, $sessions, $loginGuard): Response|View {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            abort_unless(hash_equals($user->password, $lockedUser->password)
                && (int) $user->security_session_version === (int) $lockedUser->security_session_version, 419);
            $user = $lockedUser;
            if (app(TwoFactorAuthentication::class)->enabled($user) && ! app(TwoFactorLogin::class)->verified($request, $user)) {
                app(TwoFactorLogin::class)->begin($request, $user);

                return redirect()->route('two-factor.challenge');
            }
            $ownerToken = Str::random(64);

            $expectedVersion = (int) $user->getAttribute('security_session_version');

            if (! $loginGuard->claimAfterCredentials($user, $ownerToken, $expectedVersion, $sessions)) {
                $request->session()->put(SingleDeviceSession::PENDING_KEY, [
                    'user_id' => $user->getKey(),
                    'remember' => $remember,
                    'two_factor_version' => (int) $user->two_factor_version,
                    'two_factor_verified' => app(TwoFactorLogin::class)->verified($request, $user),
                    'session_id' => $request->session()->getId(),
                    'password_fingerprint' => $user->password,
                    'security_session_version' => $expectedVersion,
                    'created_at' => now()->timestamp,
                    'context_token' => app(CustomerAuthContext::class)->tokenFromRequest($request),
                ]);

                $contextToken = app(CustomerAuthContext::class)->tokenFromRequest($request);

                return response()->view($contextToken === null ? 'auth.login' : 'customer-auth.session-conflict', [
                    'sessionConflict' => true,
                    'contextToken' => $contextToken,
                    'barbershop' => $contextToken === null ? null : app(CustomerAuthContext::class)->barbershopForToken($contextToken),
                ])->header('Cache-Control', 'no-store, private');
            }

            $request->session()->put(SingleDeviceSession::OWNER_TOKEN_KEY, $ownerToken);
            $user->refresh();
            Auth::login($user, $remember);

            return $this->redirectAuthenticatedUser($request, $invitations, $user);
        });
    }

    private function redirectAuthenticatedUser(Request $request, CustomerInvitationService $invitations, User $user): RedirectResponse
    {
        $contextToken = app(CustomerAuthContext::class)->tokenFromRequest($request);
        if ($contextToken !== null) {
            $contexts = app(CustomerAuthContext::class);
            $barbershop = $contexts->barbershopForToken($contextToken);
            $context = $contexts->requireToken($contextToken, $barbershop, [CustomerAuthContext::LOGIN, CustomerAuthContext::REGISTRATION], $user);
            if ($user->email_verified_at === null) {
                app(CustomerAccountVerification::class)->issue($request, $barbershop, $user, $contextToken);

                return redirect()->route('customer.auth.verification.notice', [
                    'barbershop' => $barbershop,
                    'context' => $contextToken,
                ])->with('status', 'Si la cuenta necesita verificación, enviaremos un código al correo asociado.');
            }

            if ($contexts->hasInvitationIntent($contextToken, $barbershop, $user)) {
                $invitationToken = $contexts->invitationIntent($contextToken, $barbershop, $user);
                abort_unless($invitationToken !== null, 410);

                return redirect()->route('customer-invitations.show', ['token' => $invitationToken]);
            }

            if ($context['operation'] === CustomerAuthContext::REGISTRATION) {
                return redirect()->route('customer.join.show', ['barbershop' => $barbershop]);
            }

            $destination = CustomerDestination::forBarbershop($user, $barbershop);

            return redirect()->route($destination['route'], $destination['parameters']);
        }

        $intendedUrl = $request->session()->pull('url.intended');
        $invitationPath = $invitations->intendedPathForUser($intendedUrl, $user);

        if ($invitationPath !== null) {
            return redirect()->to($invitationPath);
        }

        $destination = CustomerDestination::forUser($user);

        abort_if($destination === null, 403, 'No hay un destino disponible para esta cuenta.');

        if ($destination['route'] === 'customer.auth.verification.notice') {
            $barbershop = $destination['parameters']['barbershop'];
            $contextToken = app(CustomerAuthContext::class)->issue($barbershop, CustomerAuthContext::VERIFICATION);
            app(CustomerAuthContext::class)->bindUser($contextToken, $barbershop, $user);
            app(CustomerAccountVerification::class)->issue($request, $barbershop, $user, $contextToken);

            return redirect()->route($destination['route'], [
                ...$destination['parameters'],
                'context' => $contextToken,
            ]);
        }

        if ($intendedUrl !== null) {
            $allowedIntendedPath = $this->allowedIntendedDashboardPath($intendedUrl, $user);

            if ($allowedIntendedPath !== null) {
                return redirect()->to($allowedIntendedPath);
            }
        }

        return redirect()->route($destination['route'], $destination['parameters']);
    }

    private function allowedIntendedDashboardPath(string $intendedUrl, User $user): ?string
    {
        if ($this->isExternalUrl($intendedUrl)) {
            return null;
        }

        $intendedPath = parse_url($intendedUrl, PHP_URL_PATH) ?: '/';

        if ($intendedPath === route('platform.dashboard', absolute: false)) {
            return $user?->is_platform_admin ? $intendedPath : null;
        }

        if ($intendedPath === route('tenant.selector', absolute: false)) {
            $destination = TenantDashboard::destinationFor($user);

            return ($destination['route'] ?? null) === 'tenant.selector' ? $intendedPath : null;
        }

        $tenantPrefix = '/barbershops/';
        $tenantSuffix = '/dashboard';

        if (! str_starts_with($intendedPath, $tenantPrefix) || ! str_ends_with($intendedPath, $tenantSuffix)) {
            return null;
        }

        $slug = substr($intendedPath, strlen($tenantPrefix), -strlen($tenantSuffix));

        if ($slug === false || $slug === '') {
            return null;
        }

        $barbershop = Barbershop::query()->where('slug', $slug)->first();

        if ($barbershop === null || ! TenantDashboard::canUseTenantDashboard($user, $barbershop)) {
            return null;
        }

        return $intendedPath;
    }

    private function isExternalUrl(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        if ($host === null) {
            return false;
        }

        return $host !== parse_url(config('app.url'), PHP_URL_HOST);
    }

    public function confirmSessionTransfer(Request $request, SingleDeviceSession $sessions, CustomerInvitationService $invitations, SecurityAuditLogger $auditLogger, AccountLoginGuard $loginGuard): RedirectResponse
    {
        $pending = $request->session()->get(SingleDeviceSession::PENDING_KEY);

        return DB::transaction(function () use ($request, $sessions, $invitations, $auditLogger, $loginGuard, $pending): RedirectResponse {
            abort_unless(
                is_array($pending)
                && (($pending['context_token'] ?? null) === null
                    ? $request->input('_context') === null
                    : is_string($pending['context_token']) && hash_equals($pending['context_token'], (string) $request->input('_context')))
                && ($pending['session_id'] ?? null) === $request->session()->getId()
                && is_int($pending['created_at'] ?? null)
                && $pending['created_at'] >= now()->subMinutes(10)->timestamp,
                419,
            );

            $user = User::query()->lockForUpdate()->findOrFail($pending['user_id']);

            abort_unless(
                isset($pending['password_fingerprint'], $pending['security_session_version'])
                && is_int($pending['security_session_version'])
                && hash_equals($pending['password_fingerprint'], $user->password)
                && $pending['security_session_version'] === (int) $user->getAttribute('security_session_version'),
                419,
            );

            if (is_string($pending['context_token'] ?? null)) {
                $contexts = app(CustomerAuthContext::class);
                $barbershop = $contexts->barbershopForToken($pending['context_token']);
                $contexts->requireToken($pending['context_token'], $barbershop, [CustomerAuthContext::LOGIN, CustomerAuthContext::REGISTRATION], $user);
            }

            abort_unless(
                ! app(TwoFactorAuthentication::class)->enabled($user)
                    || (($pending['two_factor_verified'] ?? false) === true
                        && ($pending['two_factor_version'] ?? null) === (int) $user->two_factor_version
                        && app(TwoFactorLogin::class)->verified($request, $user)),
                419,
            );

            $ownerToken = Str::random(64);

            abort_unless(
                $loginGuard->confirmTransfer($user, $ownerToken, $pending['security_session_version'], $sessions),
                419,
            );

            $request->session()->forget(SingleDeviceSession::PENDING_KEY);
            $request->session()->put(SingleDeviceSession::OWNER_TOKEN_KEY, $ownerToken);
            if (is_string($pending['context_token'] ?? null)) {
                $request->merge(['_context' => $pending['context_token']]);
            }
            $user->refresh();
            Auth::login($user, (bool) ($pending['remember'] ?? false));
            $auditLogger->record('session.transfer_confirmed', $user, $user, request: $request);

            return $this->redirectAuthenticatedUser($request, $invitations, $user);
        });
    }

    public function cancelSessionTransfer(Request $request): RedirectResponse
    {
        $pending = $request->session()->get(SingleDeviceSession::PENDING_KEY);
        abort_unless(is_array($pending)
            && (($pending['context_token'] ?? null) === null
                ? $request->input('_context') === null
                : is_string($pending['context_token']) && hash_equals($pending['context_token'], (string) $request->input('_context'))), 419);
        $request->session()->forget(SingleDeviceSession::PENDING_KEY);
        if (is_array($pending) && is_string($pending['context_token'] ?? null)) {
            try {
                $barbershop = app(CustomerAuthContext::class)->barbershopForToken($pending['context_token']);

                return redirect()->route('customer.auth.login', ['barbershop' => $barbershop]);
            } catch (\Throwable) {
                // Fall back to the global staff login when the contextual operation expired.
            }
        }

        return redirect()->route('login');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request, SingleDeviceSession $sessions): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            PushSubscription::query()
                ->where('user_id', $user->getAuthIdentifier())
                ->where('session_hash', hash('sha256', $request->session()->getId()))
                ->delete();
        }

        if ($user !== null) {
            $ownerToken = $request->session()->get(SingleDeviceSession::OWNER_TOKEN_KEY);

            if (is_string($ownerToken)) {
                $sessions->release($user, $ownerToken);
            }
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
