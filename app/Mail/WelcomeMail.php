<?php

namespace App\Mail;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Hesabı yeni oluşturulan üyeye bir kez giden hoş geldin e-postası. */
class WelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user) {}

    /**
     * Yanıt tarayıcıya gittikten sonra gönderir: kuyruk işçisi gerektirmez, kaydı yavaşlatmaz
     * ve SMTP hatası kayıt akışını bozmaz.
     */
    public static function sendAfterResponse(User $user): void
    {
        if (blank($user->email)) return;

        dispatch(function () use ($user): void {
            try {
                Mail::to($user->email)->send(new self($user));
            } catch (Throwable $exception) {
                report($exception);
            }
        })->afterResponse();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->siteName().' topluluğuna hoş geldin');
    }

    public function content(): Content
    {
        // E-postayla kayıtta ad, otomatik üretilen kullanıcı adıdır (user3f9a…); hitapta kullanılmaz.
        $name = trim((string) $this->user->name);

        return new Content(view: 'emails.welcome', with: [
            'siteName' => $this->siteName(),
            'recipientName' => $name !== '' && $name !== $this->user->username ? $name : null,
        ]);
    }

    private function siteName(): string
    {
        $settings = SiteSetting::current();

        return filled($settings?->brand_name) ? $settings->brand_name : 'OgraFi';
    }
}
