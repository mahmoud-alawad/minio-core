<?php

namespace Minio\Database\Seeders;

use Minio\Models\EmailTemplate;
use Illuminate\Database\Seeder;

class EmailTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $locales = \array_keys(config(
            'localization.supportedLocales'
        ));

        EmailTemplate::updateOrCreate(
            ['key' => 'welcome'],
            [
                'description' => 'Sent to a new user after their account is created.',

                'subject' => $this->onlySupportedLocales([
                    'it' => 'Benvenuto {{ $name }}!',
                    'en' => 'Welcome {{ $name }}!',
                    'ar' => 'مرحباً {{ $name }}!',
                ], $locales),

                'body' => $this->onlySupportedLocales([
                    'it' => <<<'HTML'
                        <h1>Ciao {{ $name }}!</h1>
                        <p>Grazie per esserti registrato su {{ config('app.name') }}.</p>
                        <p>Il tuo account è stato creato correttamente.</p>
                        HTML,
                    'en' => <<<'HTML'
                        <h1>Hello {{ $name }}!</h1>
                        <p>Thank you for registering on {{ config('app.name') }}.</p>
                        <p>Your account has been created successfully.</p>
                        HTML,
                    'ar' => <<<'HTML'
                        <h1>مرحباً {{ $name }}!</h1>
                        <p>شكراً لتسجيلك في {{ config('app.name') }}.</p>
                        <p>تم إنشاء حسابك بنجاح.</p>
                        HTML,
                ], $locales),

                'from_name' => $this->onlySupportedLocales([
                    'it' => 'Supporto',
                    'en' => 'Support',
                    'ar' => 'الدعم',
                ], $locales),

                'active' => true,
            ]
        );

        EmailTemplate::updateOrCreate(
            ['key' => 'email_verification'],
            [
                'description' => 'Sent to a new user with a link to confirm their email address.',

                'subject' => $this->onlySupportedLocales([
                    'it' => 'Conferma la tua email',
                    'en' => 'Confirm your email',
                    'ar' => 'تأكيد بريدك الإلكتروني',
                ], $locales),

                'body' => $this->onlySupportedLocales([
                    'it' => <<<'HTML'
                        <h1>Ciao {{ $name }}!</h1>
                        <p>Grazie per esserti registrato su {{ config('app.name') }}.</p>
                        <p>Per completare la registrazione, conferma il tuo indirizzo email cliccando sul pulsante qui sotto.</p>
                        <p><a style="background:#111827;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;display:inline-block;margin-top:8px" href="{{ $verification_url }}">Conferma la tua email</a></p>
                        <p>Se non hai richiesto questa registrazione, puoi ignorare questo messaggio.</p>
                        HTML,
                    'en' => <<<'HTML'
                        <h1>Hello {{ $name }}!</h1>
                        <p>Thank you for registering on {{ config('app.name') }}.</p>
                        <p>To complete your registration, please confirm your email address by clicking the button below.</p>
                        <p><a style="background:#111827;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;display:inline-block;margin-top:8px" href="{{ $verification_url }}">Confirm your email</a></p>
                        <p>If you did not request this registration, you can ignore this message.</p>
                        HTML,
                    'ar' => <<<'HTML'
                        <h1>مرحباً {{ $name }}!</h1>
                        <p>شكراً لتسجيلك في {{ config('app.name') }}.</p>
                        <p>لإكمال التسجيل، يرجى تأكيد بريدك الإلكتروني بالنقر على الزر أدناه.</p>
                        <p><a style="background:#111827;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;display:inline-block;margin-top:8px" href="{{ $verification_url }}">تأكيد بريدك الإلكتروني</a></p>
                        <p>إذا لم تطلب هذا التسجيل، يمكنك تجاهل هذه الرسالة.</p>
                        HTML,
                ], $locales),

                'from_name' => $this->onlySupportedLocales([
                    'it' => 'Supporto',
                    'en' => 'Support',
                    'ar' => 'الدعم',
                ], $locales),

                'active' => true,
            ]
        );
    }

    /**
     * Keep only the locales configured by the application.
     */
    protected function onlySupportedLocales(
        array $translations,
        array $locales
    ): array {
        return collect($locales)
            ->mapWithKeys(function (string $locale) use ($translations) {
                return [
                    $locale => $translations[$locale]
                        ?? $translations['en']
                        ?? $translations[array_key_first($translations)]
                        ?? null,
                ];
            })
            ->all();
    }
}
