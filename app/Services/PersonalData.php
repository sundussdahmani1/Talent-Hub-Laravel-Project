<?php

namespace App\Services;

use App\Models\Candidate;

class PersonalData
{
    /** Export portable des données personnelles d'un candidat (droit d'accès et de portabilité). */
    public static function export(Candidate $c): array
    {
        $c->loadMissing('applications.offer', 'applications.messages');

        return [
            'profil' => $c->only(['name', 'email', 'phone', 'city', 'years_experience', 'expected_salary', 'skills', 'languages', 'education', 'consent_at', 'consent_purpose', 'retention_until']),
            'candidatures' => $c->applications->map(fn ($a) => [
                'poste' => $a->offer->title,
                'statut' => $a->status,
                'source' => $a->source,
                'date' => $a->applied_at,
                'lettre' => $a->cover_letter,
                'reponses' => $a->answers,
                'messages' => $a->messages->map(fn ($m) => $m->only(['subject', 'body', 'sent_at']))->all(),
            ])->all(),
        ];
    }
}
