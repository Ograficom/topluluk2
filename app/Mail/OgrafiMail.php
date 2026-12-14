<?php

namespace App\Mail;

use App\Models\SiteSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * OgraFi temalı genel e-posta. emails.layouts.ografi şablonunu kullanır.
 *
 * Örnek:
 *   Mail::to($user)->send(
 *       OgrafiMail::make('Yazın yayında')
 *           ->heading('Yazın yayınlandı 🎉')
 *           ->greeting('Merhaba '.$user->displayName().',')
 *           ->line('"Göbekli Tepe" başlıklı yazın artık herkese açık.')
 *           ->panel(['Kanal' => 'Tarih', 'Yayın tarihi' => now()->format('d.m.Y H:i')])
 *           ->action('Yazıyı görüntüle', $url)
 *   );
 */
class OgrafiMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $data = [
        'introLines' => [],
        'outroLines' => [],
        'panelRows' => [],
    ];

    public function __construct(public string $subjectLine = '') {}

    public static function make(string $subject): self
    {
        return new self($subject);
    }

    public function heading(string $heading): self { $this->data['heading'] = $heading; return $this; }

    public function eyebrow(string $eyebrow): self { $this->data['eyebrow'] = $eyebrow; return $this; }

    public function greeting(string $greeting): self { $this->data['greeting'] = $greeting; return $this; }

    public function preheader(string $text): self { $this->data['preheader'] = $text; return $this; }

    /** Düğmeden önceki paragraf. */
    public function line(string $line): self { $this->data['introLines'][] = $line; return $this; }

    /** Düğmeden sonraki küçük not. */
    public function outro(string $line): self { $this->data['outroLines'][] = $line; return $this; }

    /** @param array<string, string> $rows etiket => değer */
    public function panel(array $rows, ?string $title = null): self
    {
        $this->data['panelRows'] = $rows;
        $this->data['panelTitle'] = $title;

        return $this;
    }

    /** @param 'primary'|'secondary'|'danger' $variant */
    public function action(string $text, string $url, string $variant = 'primary'): self
    {
        $this->data['actionText'] = $text;
        $this->data['actionUrl'] = $url;
        $this->data['actionVariant'] = $variant;

        return $this;
    }

    public function footerNote(string $note): self { $this->data['footerNote'] = $note; return $this; }

    public function envelope(): Envelope
    {
        $settings = SiteSetting::current();
        $brand = filled($settings?->brand_name) ? $settings->brand_name : 'OgraFi';

        return new Envelope(subject: $this->subjectLine !== '' ? $this->subjectLine.' — '.$brand : $brand);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.ografi-mesaj', with: $this->data + ['subjectLine' => $this->subjectLine]);
    }
}
