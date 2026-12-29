<?php

namespace App\Services;

use App\Jobs\ProcessApplication;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\JobOffer;
use App\Models\User;
use App\Support\SecureStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Création d'une candidature (site carrière), avec détection de doublon sur e-mail, téléphone et empreinte. */
class ApplicationIntake
{
    public function __construct(
        private DuplicateDetector $duplicates,
        private PipelineService $pipeline,
        private SkillNormalizer $skills,
    ) {}

    /** @return array{application: Application, existing: bool} */
    public function submit(JobOffer $offer, array $data, ?UploadedFile $cv, string $source = 'site_carriere'): array
    {
        $company = $offer->company;
        $email = isset($data['email']) ? mb_strtolower(trim($data['email'])) : null;

        $manualSkills = collect(preg_split('/[,;\n]+/', $data['skills'] ?? '', -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($s) => $this->skills->canonical(trim($s)))->filter()->unique()->values()->all();

        return DB::transaction(function () use ($offer, $company, $data, $cv, $source, $email, $manualSkills) {
            $candidate = $this->duplicates->exact($email, $data['phone'] ?? null);

            if ($candidate) {
                $existing = Application::where('candidate_id', $candidate->id)
                    ->where('job_offer_id', $offer->id)->where('status', 'active')->first();
                if ($existing) {
                    return ['application' => $existing, 'existing' => true];
                }
            } else {
                $fingerprint = DuplicateDetector::fingerprint($data['name'], $data['city'] ?? null);
                $similar = Candidate::visible()->where('fingerprint', $fingerprint)->first();
                $candidate = new Candidate([
                    'name' => $data['name'],
                    'email' => $email,
                    'fingerprint' => $fingerprint,
                    'possible_duplicate_of' => $similar?->id, // à vérifier par un recruteur, jamais fusionné automatiquement
                ]);
            }

            $candidate->fill(array_filter([
                'phone' => $data['phone'] ?? null,
                'phone_norm' => DuplicateDetector::normalizePhone($data['phone'] ?? null),
                'city' => $data['city'] ?? null,
                'years_experience' => $data['years_experience'] ?? null,
                'expected_salary' => $data['expected_salary'] ?? null,
                'equity_group' => $data['equity_group'] ?? null,
            ], fn ($v) => $v !== null && $v !== ''));

            $candidate->skills = array_values(array_unique(array_merge($candidate->skills ?? [], $manualSkills)));
            $candidate->consent_at = now();
            $candidate->consent_purpose = 'Traitement de candidature chez '.$company->name;
            $candidate->retention_until = now()->addMonths($company->retention_months)->toDateString();
            $candidate->portal_token ??= Str::random(48);

            if ($cv) {
                SecureStore::delete($candidate->cv_path);
                $candidate->cv_path = SecureStore::put($cv, 'cv/'.$company->id);
                $candidate->cv_ext = strtolower($cv->getClientOriginalExtension());
                $candidate->cv_status = 'none';
                $candidate->cv_text = null;
            } elseif ($candidate->cv_status === 'none' && $manualSkills) {
                $candidate->cv_status = 'manual';
            }
            $candidate->save();

            // Parrainage : un lien ?ref= d'un collègue de l'entreprise attribue la candidature à la cooptation.
            $referrer = ! empty($data['ref']) ? User::where('company_id', $company->id)->find((int) $data['ref']) : null;

            $application = Application::create([
                'job_offer_id' => $offer->id,
                'candidate_id' => $candidate->id,
                'referrer_id' => $referrer?->id,
                'source' => $referrer ? 'cooptation' : (array_key_exists($source, config('talenthub.sources')) ? $source : 'autre'),
                'tracking_token' => Str::random(48),
                'cover_letter' => $data['cover_letter'] ?? null,
                'answers' => $data['answers'] ?? null,
                'applied_at' => now(),
            ]);

            if ($first = $offer->stages()->first()) {
                $this->pipeline->enter($application, $first, null, null, 'apply');
            }

            ProcessApplication::dispatch($application->id)->afterCommit();

            return ['application' => $application, 'existing' => false];
        });
    }
}
