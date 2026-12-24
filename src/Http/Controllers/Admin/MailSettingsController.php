<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Minio\Http\Controllers\Controller;
use Minio\Services\Admin\AdminApiPresenter;
use Minio\Services\Admin\MailSettingsService;

class MailSettingsController extends Controller
{
    public function __construct(
        private readonly MailSettingsService $mail,
    ) {}

    /**
     * Show the mail configuration form.
     */
    public function edit(): JsonResponse
    {
        return response()->json(app(AdminApiPresenter::class)->singleton(
            __('mail_settings.title'),
            $this->fields(),
            Arr::except($this->mail->settings(), ['password']) + ['password' => ''],
            [[
                'label' => __('mail_settings.send_test'),
                'url' => route('admin.mail-settings.test', [], false),
                'method' => 'POST',
            ]],
        ));
    }

    /**
     * Save the mail configuration.
     */
    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'mailer' => [
                'required',
                'string',
                Rule::in(['smtp', 'log', 'sendmail', 'ses', 'postmark', 'resend']),
            ],
            'host' => ['nullable', 'string', 'max:255'],
            'port' => ['nullable', 'integer', 'between:1,65535'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'encryption' => ['nullable', 'string', Rule::in(['', 'tls', 'ssl'])],
            'timeout' => ['nullable', 'integer', 'min:1'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
        ]);

        $this->mail->save($data);

        if ($request->expectsJson()) {
            return response()->json(['message' => __('admin.updated')]);
        }

        return redirect()
            ->route('admin.mail-settings.edit')
            ->with('success', __('admin.updated'));
    }

    /**
     * Send a test email to the current admin using the stored settings.
     */
    public function test(Request $request): RedirectResponse|JsonResponse
    {
        $result = $this->mail->sendTest(Auth::user()->email);

        if ($request->expectsJson()) {
            return response()->json(
                ['message' => $result['message'], 'ok' => $result['ok']],
                $result['ok'] ? 200 : 422,
            );
        }

        return redirect()
            ->route('admin.mail-settings.edit')
            ->with(
                $result['ok'] ? 'success' : 'error',
                $result['message']
            );
    }

    /**
     * Field definitions for the React form (the Blade view lays them out by hand).
     *
     * @return array<string, array<string, mixed>>
     */
    private function fields(): array
    {
        $transport = __('mail_settings.transport');
        $sender = __('mail_settings.sender');

        return [
            'mailer' => [
                'type' => 'select', 'label' => 'mail_settings.mailer', 'help' => 'mail_settings.mailer_help',
                'tab' => $transport, 'width' => 50, 'rules' => ['required'],
                'options' => array_combine(
                    ['smtp', 'log', 'sendmail', 'ses', 'postmark', 'resend'],
                    ['SMTP', 'Log', 'Sendmail', 'SES', 'Postmark', 'Resend'],
                ),
            ],
            'encryption' => [
                'type' => 'select', 'label' => 'mail_settings.encryption', 'tab' => $transport, 'width' => 50,
                'options' => ['' => __('mail_settings.encryption_none'), 'tls' => 'TLS', 'ssl' => 'SSL'],
            ],
            'host' => ['type' => 'text', 'label' => 'mail_settings.host', 'tab' => $transport, 'width' => 50],
            'port' => ['type' => 'number', 'label' => 'mail_settings.port', 'tab' => $transport, 'width' => 50],
            'username' => ['type' => 'text', 'label' => 'mail_settings.username', 'tab' => $transport, 'width' => 50],
            'password' => [
                'type' => 'password', 'label' => 'mail_settings.password', 'help' => 'mail_settings.password_help',
                'placeholder' => 'mail_settings.password_placeholder', 'tab' => $transport, 'width' => 50,
            ],
            'timeout' => ['type' => 'number', 'label' => 'mail_settings.timeout', 'tab' => $transport, 'width' => 50],
            'from_address' => [
                'type' => 'email', 'label' => 'mail_settings.from_address', 'tab' => $sender, 'width' => 50, 'rules' => ['required'],
            ],
            'from_name' => [
                'type' => 'text', 'label' => 'mail_settings.from_name', 'tab' => $sender, 'width' => 50, 'rules' => ['required'],
            ],
        ];
    }
}
