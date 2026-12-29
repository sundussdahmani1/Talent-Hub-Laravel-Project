<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\JobOffer;
use App\Services\OfferFeed;
use App\Services\Scheduling\IcsFeed;
use App\Support\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

/** Diffusion par API : notifie le point d'entrée configuré par l'entreprise (agrégateur, site d'emploi, outil interne). */
class PushOfferToBoards implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $offerId, public string $event = 'offer.published') {}

    public function handle(IcsFeed $guard): void
    {
        $offer = Tenant::bypass(fn () => JobOffer::find($this->offerId));
        $company = $offer ? Company::find($offer->company_id) : null;
        if (! $offer || ! $company || ! $company->job_board_webhook_url || ! $guard->isSafeUrl($company->job_board_webhook_url)) {
            return;
        }

        $body = json_encode(['event' => $this->event, 'company' => $company->name, 'offer' => OfferFeed::item($company, $offer)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $signature = hash_hmac('sha256', $body, (string) config('app.key'));

        Http::timeout(8)->withoutRedirecting()->withHeaders(['X-TalentHub-Signature' => $signature, 'X-TalentHub-Event' => $this->event])
            ->withBody($body, 'application/json')->post($company->job_board_webhook_url)->throw();
    }
}
