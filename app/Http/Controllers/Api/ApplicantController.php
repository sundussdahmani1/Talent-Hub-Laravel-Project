<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobOffer;
use App\Services\ApplicationIntake;
use Illuminate\Http\Request;

/** Dépôt de candidature par un canal externe (site d'emploi, agrégateur) : la provenance est conservée. */
class ApplicantController extends Controller
{
    public function store(Request $request, int $id, ApplicationIntake $intake)
    {
        $offer = JobOffer::published()->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|string|max:30',
            'city' => 'nullable|string|max:80',
            'skills' => 'nullable|string|max:1000',
            'years_experience' => 'nullable|numeric|min:0|max:60',
            'cover_letter' => 'nullable|string|max:5000',
            'source' => 'required|in:'.implode(',', array_keys(config('talenthub.sources'))),
            'consent' => 'accepted',
        ]);

        $result = $intake->submit($offer, $data, null, $data['source']);

        return response()->json(['data' => [
            'application_id' => $result['application']->id,
            'existing' => $result['existing'],
            'tracking_url' => route('portal.show', $result['application']->tracking_token),
            'candidate_portal_url' => route('candidate.portal', $result['application']->candidate->portal_token),
        ]], $result['existing'] ? 200 : 201);
    }
}
