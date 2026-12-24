<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Minio\Http\Controllers\Controller;
use Minio\Http\Middleware\EnsureTwoFactorVerified;
use Minio\Models\ApiToken;
use Minio\Models\TwoFactorCredential;
use Minio\Support\Totp;

/**
 * Two-factor authentication (TOTP + recovery codes) and personal API tokens
 * for the signed-in admin.
 */
class SecurityController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($this->state($request));
    }

    public function startTwoFactor(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_if($this->credential($user->getKey())?->isConfirmed(), 422, __('security.two_factor.already_enabled'));

        $secret = Totp::generateSecret();

        TwoFactorCredential::updateOrCreate(
            ['user_id' => $user->getKey()],
            ['secret' => $secret, 'recovery_codes' => null, 'confirmed_at' => null, 'last_step' => null],
        );

        return response()->json($this->state($request) + [
            'setup' => [
                'secret' => $secret,
                'uri' => Totp::uri($secret, (string) $user->email, (string) config('app.name')),
            ],
        ]);
    }

    public function confirmTwoFactor(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string']]);
        $credential = $this->credential($request->user()->getKey());

        abort_if(! $credential || $credential->isConfirmed(), 422, __('security.two_factor.no_setup'));

        $step = Totp::verify($credential->secret, $data['code']);

        if ($step === null) {
            return response()->json(['message' => __('security.two_factor.invalid_code'), 'errors' => ['code' => [__('security.two_factor.invalid_code')]]], 422);
        }

        $recovery = $this->newRecoveryCodes();

        $credential->update([
            'confirmed_at' => now(),
            'last_step' => $step,
            'recovery_codes' => array_map(fn (string $code) => Hash::make($code), $recovery),
        ]);

        $request->session()->put(EnsureTwoFactorVerified::SESSION_KEY, $request->user()->getKey());

        return response()->json($this->state($request) + ['recovery_codes' => $recovery]);
    }

    public function disableTwoFactor(Request $request): JsonResponse
    {
        $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check((string) $request->input('password'), (string) $request->user()->getAuthPassword())) {
            return response()->json(['message' => __('security.password_invalid'), 'errors' => ['password' => [__('security.password_invalid')]]], 422);
        }

        TwoFactorCredential::where('user_id', $request->user()->getKey())->delete();
        $request->session()->forget(EnsureTwoFactorVerified::SESSION_KEY);

        return response()->json($this->state($request));
    }

    /** Answers the sign-in challenge with an authenticator code or a recovery code. */
    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string']]);
        $credential = $this->credential($request->user()->getKey());

        if (! $credential || ! $credential->isConfirmed()) {
            return response()->json(['verified' => true]);
        }

        $step = Totp::verify($credential->secret, $data['code'], $credential->last_step);
        $passed = false;

        if ($step !== null) {
            $credential->update(['last_step' => $step]);
            $passed = true;
        } else {
            $passed = $this->consumeRecoveryCode($credential, $data['code']);
        }

        if (! $passed) {
            return response()->json(['message' => __('security.two_factor.invalid_code'), 'errors' => ['code' => [__('security.two_factor.invalid_code')]]], 422);
        }

        $request->session()->put(EnsureTwoFactorVerified::SESSION_KEY, $request->user()->getKey());

        return response()->json(['verified' => true]);
    }

    public function storeToken(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'abilities' => ['nullable', 'array'],
            'abilities.*' => ['string', 'in:'.implode(',', ApiToken::ABILITIES)],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ]);

        ['plain' => $plain] = ApiToken::issue(
            $request->user()->getKey(),
            $data['name'],
            $data['abilities'] ?? ['read'],
            isset($data['expires_in_days']) ? now()->addDays((int) $data['expires_in_days']) : null,
        );

        return response()->json($this->state($request) + ['plain_token' => $plain], 201);
    }

    public function destroyToken(Request $request, int $token): JsonResponse
    {
        ApiToken::where('user_id', $request->user()->getKey())->whereKey($token)->firstOrFail()->delete();

        return response()->json($this->state($request));
    }

    /**
     * @return array<string, mixed>
     */
    private function state(Request $request): array
    {
        $userId = $request->user()->getKey();
        $credential = $this->credential($userId);

        return [
            'two_factor' => [
                'enabled' => (bool) $credential?->isConfirmed(),
                'pending_setup' => $credential !== null && ! $credential->isConfirmed(),
                'recovery_codes_left' => $credential?->isConfirmed() ? count((array) $credential->recovery_codes) : 0,
            ],
            'tokens' => ApiToken::where('user_id', $userId)->latest('id')->get()->map(fn (ApiToken $token) => [
                'id' => $token->id,
                'name' => $token->name,
                'abilities' => $token->abilities,
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'expires_at' => $token->expires_at?->toIso8601String(),
                'created_at' => $token->created_at?->toIso8601String(),
            ])->all(),
            'abilities' => ApiToken::ABILITIES,
        ];
    }

    private function credential(int|string $userId): ?TwoFactorCredential
    {
        return TwoFactorCredential::where('user_id', $userId)->first();
    }

    /**
     * @return array<int, string>
     */
    private function newRecoveryCodes(): array
    {
        return collect(range(1, 8))
            ->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))
            ->all();
    }

    private function consumeRecoveryCode(TwoFactorCredential $credential, string $code): bool
    {
        $code = Str::lower(trim($code));
        $hashes = (array) $credential->recovery_codes;

        foreach ($hashes as $index => $hash) {
            if (Hash::check($code, $hash)) {
                unset($hashes[$index]);
                $credential->update(['recovery_codes' => array_values($hashes)]);

                return true;
            }
        }

        return false;
    }
}
