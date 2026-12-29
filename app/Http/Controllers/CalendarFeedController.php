<?php

namespace App\Http\Controllers;

use App\Models\Interview;
use App\Models\User;
use App\Services\Scheduling\IcsBuilder;
use App\Support\Tenant;

class CalendarFeedController extends Controller
{
    /** Lien d'abonnement secret : à ajouter dans Google Agenda, Outlook ou Apple Calendrier. */
    public function feed(string $token, IcsBuilder $builder)
    {
        $user = User::where('calendar_token', $token)->firstOrFail();

        $interviews = Tenant::bypass(fn () => Interview::with('application.candidate')
            ->where('status', 'confirmed')->where('starts_at', '>=', now()->subMonth())
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))->get());

        return response($builder->build($interviews, 'TalentHub'), 200, ['Content-Type' => 'text/calendar; charset=utf-8']);
    }
}
