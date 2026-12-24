<?php

namespace App\Psb;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class Notice extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public string $subject, public string $url, public array $lines, public string $recipient, public string $button)
    {
        $this->afterCommit();
    }

    public function via($notifiable): array
    {
        return $notifiable->email === $this->recipient && in_array(config('mail.default'), ['smtp', 'array'], true) ? ['mail'] : [];
    }

    public function shouldSend($notifiable, string $channel): bool
    {
        return $notifiable->email === $this->recipient;
    }

    public function toMail($notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->subject)->greeting('Yth. '.$notifiable->name);
        foreach ($this->lines as $line) {
            $mail->line($line);
        }

        return $mail->action($this->button, $this->url)->line('Jangan bagikan tautan ini kepada siapa pun.');
    }

    public static function bill(Invoice $invoice, bool $paid = false): void
    {
        $user = $invoice->purchase->user;
        $lines = ['Tagihan '.$invoice->id];
        foreach ($invoice->purchase->items as $item) {
            $lines[] = $item->name.' · '.$item->quantity.' × Rp'.number_format($item->price, 0, ',', '.').' = Rp'.number_format($item->subtotal, 0, ',', '.');
        }
        $lines[] = 'Total Rp'.number_format($invoice->total, 0, ',', '.');
        $url = $paid ? rtrim(config('auth.frontend_url'), '/').'/login' : Links::make($user, 'bill', ['invoice' => $invoice->id]);
        $user->notify(new self($paid ? 'Pembayaran PSB berhasil' : 'Verifikasi email dan bayar PSB', $url, $lines, $user->email, $paid ? 'Masuk' : 'Bayar Sekarang'));
    }
}
