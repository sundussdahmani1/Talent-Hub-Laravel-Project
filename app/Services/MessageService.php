<?php

namespace App\Services;

use App\Jobs\SendMessage;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\User;

class MessageService
{
    /** Variables disponibles dans les modèles : {{candidat}}, {{offre}}, {{entreprise}}, {{lien_suivi}}, {{etape}}. */
    public function render(string $text, Application $app): string
    {
        $app->loadMissing('candidate', 'offer.company', 'stage');

        return strtr($text, [
            '{{candidat}}' => $app->candidate->name,
            '{{offre}}' => $app->offer->title,
            '{{entreprise}}' => $app->offer->company->name,
            '{{lien_suivi}}' => route('portal.show', $app->tracking_token),
            '{{etape}}' => $app->stage?->name ?? '',
        ]);
    }

    public function sendTemplate(Application $app, MessageTemplate $template, ?User $by = null): ?Message
    {
        return $this->send($app, $this->render($template->subject, $app), $this->render($template->body, $app), $by);
    }

    public function sendKind(Application $app, string $kind, ?User $by = null): ?Message
    {
        $template = MessageTemplate::where('kind', $kind)->orderBy('id')->first();

        return $template ? $this->sendTemplate($app, $template, $by) : null;
    }

    /** Message lié à une candidature. L'envoi réel passe par la file d'attente (SendMessage). */
    public function send(Application $app, string $subject, string $body, ?User $by = null): ?Message
    {
        $app->loadMissing('candidate');
        $to = $app->candidate->email;
        if (! $to || $app->candidate->anonymized_at) {
            return null;
        }

        $message = Message::create([
            'application_id' => $app->id,
            'candidate_id' => $app->candidate_id,
            'user_id' => $by?->id,
            'to_email' => $to,
            'subject' => $subject,
            'body' => $body,
            'status' => 'queued',
        ]);

        // Délai de réponse : le premier geste humain vers le candidat clôt l'attente.
        if ($by && ! $app->first_response_at) {
            $app->update(['first_response_at' => now()]);
        }

        SendMessage::dispatch($message->id);

        return $message->fresh();
    }

    /** Message à un candidat du vivier (relance), sans candidature associée. */
    public function sendToCandidate(Candidate $candidate, string $subject, string $body, ?User $by = null): ?Message
    {
        if (! $candidate->email || $candidate->anonymized_at) {
            return null;
        }

        $message = Message::create([
            'candidate_id' => $candidate->id,
            'user_id' => $by?->id,
            'to_email' => $candidate->email,
            'subject' => $subject,
            'body' => $body,
            'status' => 'queued',
        ]);
        SendMessage::dispatch($message->id);

        return $message->fresh();
    }
}
