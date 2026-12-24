<?php

namespace Minio\Services\Admin;

use Minio\Models\Setting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Persists and applies the mail (SMTP) configuration managed from the
 * admin panel.
 *
 * Values are stored in a single DB row (settings.key = "mail") rather than
 * the .env, so they can be edited from the admin UI. When the application
 * boots (or settings are saved) the stored values are written into the
 * live mail config, so outgoing email is actually powered by them.
 */
class MailSettingsService
{
    /**
     * The settings key used to store the mail configuration.
     */
    public const KEY = 'mail';

    /**
     * Returns the persisted settings merged over the env-based defaults,
     * so unset values fall back to config/mail.php.
     *
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $persisted = Setting::get(self::KEY, []) ?: [];

        return array_merge([
            'mailer' => config('mail.default', 'smtp'),
            'host' => config('mail.mailers.smtp.host', ''),
            'port' => config('mail.mailers.smtp.port', 587),
            'username' => config('mail.mailers.smtp.username', ''),
            'password' => '',
            'encryption' => config('mail.mailers.smtp.encryption', 'tls'),
            'timeout' => null,
            'from_address' => config('mail.from.address', ''),
            'from_name' => config('mail.from.name', ''),
        ], $persisted);
    }

    /**
     * Persists the given (already validated) settings and re-applies them
     * to the running configuration.
     */
    public function save(array $data): void
    {
        $current = $this->settings();

        $settings = [
            'mailer' => $data['mailer'] ?? $current['mailer'],
            'host' => $data['host'] ?? $current['host'],
            'port' => $data['port'] ?? $current['port'],
            'username' => $data['username'] ?? $current['username'],
            'password' => $data['password'] ?? $current['password'],
            'encryption' => $data['encryption'] ?? $current['encryption'],
            'timeout' => $data['timeout'] ?? $current['timeout'],
            'from_address' => $data['from_address'] ?? $current['from_address'],
            'from_name' => $data['from_name'] ?? $current['from_name'],
        ];

        /*
         * Keep the previously stored password when the field is left blank.
         */
        if (empty($settings['password']) && ! empty($current['password'])) {
            $settings['password'] = $current['password'];
        }

        Setting::put(self::KEY, $settings);

        $this->apply($settings);
    }

    /**
     * Writes the persisted settings into the live mail config so that any
     * subsequent Mail::send() call uses them.
     */
    public function apply(?array $settings = null): void
    {
        $settings ??= Setting::get(self::KEY);

        if (! is_array($settings) || $settings === []) {
            return;
        }

        $mailer = $settings['mailer'] ?? 'smtp';

        if ($mailer === 'smtp') {
            Config::set('mail.mailers.smtp', array_merge(
                config('mail.mailers.smtp', []),
                array_filter([
                    'host' => $settings['host'] ?? null,
                    'port' => $settings['port'] ?? null,
                    'username' => $settings['username'] ?? null,
                    'password' => $settings['password'] ?? null,
                    'encryption' => $settings['encryption'] ?? null,
                    'timeout' => $settings['timeout'] ?? null,
                ], fn ($value) => $value !== null && $value !== ''),
            ));
        }

        Config::set('mail.default', $mailer);

        Config::set('mail.from.address', $settings['from_address'] ?? config('mail.from.address'));
        Config::set('mail.from.name', $settings['from_name'] ?? config('mail.from.name'));
    }

    /**
     * Sends a test email to the given address using the persisted settings.
     *
     * @return array{ok: bool, message: string}
     */
    public function sendTest(string $to): array
    {
        $this->apply();

        try {
            $app = config('app.name');

            Mail::raw(
                (string) __('mail_settings.test_email_body', ['app' => $app]),
                function ($message) use ($to, $app) {
                    $message->to($to)
                        ->subject(__('mail_settings.test_email_subject', ['app' => $app]));
                }
            );

            return [
                'ok' => true,
                'message' => __('mail_settings.test_email_sent', ['email' => $to]),
            ];
        } catch (Throwable $e) {
            Log::error('Test email failed', [
                'to' => $to,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
