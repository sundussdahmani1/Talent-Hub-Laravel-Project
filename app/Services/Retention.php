<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Message;
use App\Models\Note;
use App\Support\Audit;
use App\Support\SecureStore;
use App\Support\Tenant;
use Illuminate\Support\Str;

class Retention
{
    /** Anonymise les candidats dont la durée de conservation est échue et qui n'ont plus de candidature en cours. */
    public function purge(): int
    {
        $count = 0;

        Tenant::bypass(function () use (&$count) {
            Candidate::query()
                ->whereNull('anonymized_at')
                ->whereNotNull('retention_until')
                ->where('retention_until', '<', now()->toDateString())
                ->chunkById(200, function ($chunk) use (&$count) {
                    foreach ($chunk as $candidate) {
                        if (Application::where('candidate_id', $candidate->id)->where('status', 'active')->exists()) {
                            continue;
                        }
                        $this->anonymize($candidate);
                        $count++;
                    }
                });
        });

        return $count;
    }

    /**
     * Efface les données personnelles mais garde les candidatures (étapes, dates, source, score),
     * ce qui préserve les statistiques agrégées et les références croisées.
     */
    public function anonymize(Candidate $candidate): void
    {
        Tenant::bypass(function () use ($candidate) {
            SecureStore::delete($candidate->cv_path);

            $apps = Application::where('candidate_id', $candidate->id)->get();
            foreach ($apps as $app) {
                Note::where('application_id', $app->id)->get()->each(function ($note) {
                    SecureStore::delete($note->attachment_path);
                    $note->update(['body' => '[supprimé]', 'attachment_path' => null, 'attachment_name' => null, 'mentions' => null]);
                });
                Message::where('application_id', $app->id)->delete();
                $app->evaluations()->update(['comment' => null]);
                $app->update([
                    'cover_letter' => null,
                    'answers' => null,
                    'offer_letter' => null,
                    'offer_signature_name' => null,
                    'tracking_token' => Str::random(48), // l'ancien lien de suivi cesse de fonctionner
                ]);
            }

            $candidate->forceFill([
                'name' => 'Candidat anonymisé n°'.$candidate->id,
                'email' => null, 'phone' => null, 'phone_norm' => null, 'city' => null,
                'education' => null, 'cv_path' => null, 'cv_ext' => null, 'cv_text' => null,
                'fingerprint' => null, 'tags' => null, 'consent_purpose' => null,
                'portal_token' => null,
                'possible_duplicate_of' => null, 'anonymized_at' => now(),
            ])->save();

            app(SearchIndex::class)->forget($candidate->id);
            Audit::log('candidate.anonymize', $candidate, [], $candidate->company_id);
        });
    }
}
