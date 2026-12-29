<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\Message;
use App\Support\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $messageId) {}

    public function handle(): void
    {
        $message = Tenant::bypass(fn () => Message::find($this->messageId));
        if (! $message || $message->status === 'sent') {
            return;
        }

        $company = Company::find($message->company_id);
        // Le domaine d'envoi est celui de l'entreprise (SPF, DKIM et DMARC à configurer côté DNS), sinon l'adresse par défaut.
        $from = $company?->mail_from ?: config('mail.from.address');
        $html = nl2br(preg_replace('~(https?://[^\s<]+)~', '<a href="$1">$1</a>', e($message->body)), false);

        try {
            Mail::html($html, function ($mail) use ($message, $from, $company) {
                $mail->to($message->to_email)->from($from, $company?->name ?? config('app.name'))->subject($message->subject);
            });
            Tenant::bypass(fn () => $message->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]));
        } catch (\Throwable $e) {
            report($e);
            Tenant::bypass(fn () => $message->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 250)]));
        }
    }
}
