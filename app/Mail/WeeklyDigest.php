<?php

namespace App\Mail;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;

/** Haftalık özet e-postası: okurun takip ettiği yazar, kanal ve etiketlerden haftanın öne çıkan yazıları. */
class WeeklyDigest extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public Collection $posts, public bool $personal) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->personal ? 'Bu hafta senin için seçtiklerimiz' : 'Bu hafta OgraFi\'de öne çıkanlar').' — '.$this->siteName());
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        $settings = SiteSetting::current();

        return new Content(view: 'emails.weekly-digest', with: [
            'recipientName' => $this->user->displayName(),
            'posts' => $this->posts,
            'personal' => $this->personal,
            'siteName' => $this->siteName(),
            'logoUrl' => filled($settings?->brandLogoUrl()) ? url($settings->brandLogoUrl()) : url('/assets/img/meta/pwa-icon-192.png'),
            'unsubscribeUrl' => $this->unsubscribeUrl(),
            'settingsUrl' => route('settings.section', 'bildirimler'),
            'weekLabel' => now()->subDays(6)->locale('tr')->translatedFormat('j F').' – '.now()->locale('tr')->translatedFormat('j F Y'),
        ]);
    }

    private function siteName(): string
    {
        $settings = SiteSetting::current();

        return filled($settings?->brand_name) ? $settings->brand_name : 'OgraFi';
    }

    private function unsubscribeUrl(): string
    {
        return URL::signedRoute('digest.unsubscribe', ['user' => $this->user->id]);
    }
}
