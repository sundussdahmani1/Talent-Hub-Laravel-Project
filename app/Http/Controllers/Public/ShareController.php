<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\CandidateShare;
use App\Support\Audit;
use App\Support\Tenant;
use Illuminate\Http\Request;

/** Consentement explicite du candidat avant qu'un cabinet partage son profil avec une entreprise cliente. */
class ShareController extends Controller
{
    public function show(string $token)
    {
        $share = $this->find($token);

        return view('portal.share', [
            'share' => $share,
            'agency' => $share->company,
            'client' => $share->target,
            'candidate' => Tenant::bypass(fn () => $share->candidate),
        ]);
    }

    public function answer(Request $request, string $token)
    {
        $share = $this->find($token);
        abort_if($share->consented_at || $share->declined_at, 410);

        if (! $request->boolean('accept')) {
            $share->update(['declined_at' => now()]);

            return redirect()->route('home')->with('ok', __('Votre refus est enregistré, rien n\'a été partagé.'));
        }

        $source = Tenant::bypass(fn () => Candidate::findOrFail($share->candidate_id));
        Tenant::within($share->to_company_id, function () use ($source, $share) {
            $client = $share->target;
            Candidate::create($source->only(['name', 'email', 'phone', 'phone_norm', 'city', 'years_experience', 'expected_salary', 'skills', 'languages', 'education', 'fingerprint']) + [
                'company_id' => $client->id,
                'consent_at' => now(),
                'consent_purpose' => 'Partage par '.$share->company->name.' avec '.$client->name,
                'retention_until' => now()->addMonths($client->retention_months)->toDateString(),
                'tags' => ['via '.$share->company->name],
            ]);
            Audit::log('candidate.share_accepted', null, ['from' => $share->company_id], $client->id);
        });
        $share->update(['consented_at' => now()]);

        return redirect()->route('home')->with('ok', __('Merci, votre profil a été transmis avec votre accord.'));
    }

    private function find(string $token): CandidateShare
    {
        return Tenant::bypass(fn () => CandidateShare::with('company', 'target')->where('token', $token)->firstOrFail());
    }
}
