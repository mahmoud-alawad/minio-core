<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The admin panel's own sign-in, sign-out and password screens' entry point.
 * It authenticates against the application's default guard, so users stay
 * shared with the site while the panel owns its login page.
 */
class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function show(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.dashboard');
        }

        $prefix = '/'.trim((string) config('cms.admin_prefix', 'admin'), '/');
        $locales = (array) config('localization.supportedLocales', []);

        return view('admin.spa', [
            'bootstrap' => [
                'guest' => true,
                'app' => ['name' => config('app.name'), 'prefix' => $prefix],
                'locale' => app()->getLocale(),
                'dir' => app()->getLocale() === 'ar' ? 'rtl' : 'ltr',
                'locales' => [],
                'resources' => [],
                'navigation' => [],
                'strings' => trans('admin'),
                'extraStrings' => [],
                'mediaBase' => '',
                'login' => [
                    'action' => route('admin.login.store', [], false),
                    'email' => (string) old('email', ''),
                    'errors' => $request->session()->get('errors')?->getBag('default')->all() ?? [],
                    'status' => (string) $request->session()->get('status', ''),
                ],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            event(new Lockout($request));

            throw ValidationException::withMessages([
                'email' => __('admin.login.throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages(['email' => __('admin.login.failed')]);
        }

        RateLimiter::clear($throttleKey);

        $user = $request->user();

        if (method_exists($user, 'markLogin')) {
            $user->markLogin();
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
