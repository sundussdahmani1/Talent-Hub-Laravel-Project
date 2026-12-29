<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Assessment;
use App\Models\JobOffer;
use App\Models\MessageTemplate;
use App\Models\PipelineStage;
use App\Models\Scorecard;
use App\Services\DomainCheck;
use App\Services\Quota;
use App\Services\Scheduling\IcsFeed;
use App\Support\Antivirus;
use App\Support\Audit;
use App\Support\SecureStore;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SettingsController extends Controller
{
    public function edit()
    {
        $company = app('company');

        return Inertia::render('Settings/Company', [
            'company' => $company->only(['id', 'name', 'slug', 'tagline', 'theme_color', 'career_domain', 'timezone', 'default_locale', 'retention_months', 'mail_from', 'approval_mode', 'career_locales', 'logo_path', 'job_board_webhook_url', 'mail_dkim_selector']),
            'planLabel' => $company->planLimits()['label'],
            'usage' => Quota::usage($company),
            'stages' => PipelineStage::whereNull('job_offer_id')->orderBy('position')->get()->map(fn ($stage) => $stage->only(['id', 'name', 'kind', 'position', 'scorecard_id', 'assessment_id', 'auto_template_id', 'auto_advance_score']))->values(),
            'scorecards' => Scorecard::orderBy('name')->get(['id', 'name']),
            'assessments' => Assessment::orderBy('title')->get(['id', 'title']),
            'templates' => MessageTemplate::orderBy('name')->get(['id', 'name']),
            'locales' => config('talenthub.locales'),
            'timezones' => ['Africa/Casablanca', 'Europe/Paris', 'Europe/London', 'UTC', 'Asia/Dubai', 'America/New_York'],
            'domainCheck' => session('domain_check', []),
        ]);
    }

    public function update(Request $request)
    {
        $company = app('company');
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'tagline' => 'nullable|string|max:160',
            'theme_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'career_domain' => 'nullable|string|max:190|unique:companies,career_domain,'.$company->id,
            'timezone' => 'required|timezone',
            'default_locale' => 'required|in:'.implode(',', array_keys(config('talenthub.locales'))),
            'retention_months' => 'required|integer|min:1|max:60',
            'mail_from' => 'nullable|email|max:190',
            'approval_mode' => 'required|in:optional,required,budget',
            'career_locales' => 'nullable|array',
            'career_locales.*' => 'in:'.implode(',', array_keys(config('talenthub.locales'))),
            'job_board_webhook_url' => 'nullable|url|max:300',
            'mail_dkim_selector' => 'nullable|string|max:60|regex:/^[A-Za-z0-9._-]+$/',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:1024',
        ]);

        if (! empty($data['job_board_webhook_url']) && ! app(IcsFeed::class)->isSafeUrl($data['job_board_webhook_url'])) {
            return back()->withInput()->withErrors(['job_board_webhook_url' => __('Le lien doit être en https et accessible publiquement.')]);
        }

        $data['career_locales'] = ! empty($data['career_locales']) ? implode(',', $data['career_locales']) : null;
        if ($request->hasFile('logo')) {
            if (! Antivirus::clean($request->file('logo'))) {
                return back()->withErrors(['logo' => __('Ce fichier a été refusé par l\'analyse antivirus.')]);
            }
            SecureStore::delete($company->logo_path);
            $data['logo_path'] = SecureStore::put($request->file('logo'), 'logos/'.$company->id);
        } elseif ($request->boolean('remove_logo')) {
            SecureStore::delete($company->logo_path);
            $data['logo_path'] = null;
        }
        unset($data['logo']);
        $company->update($data);
        Audit::log('settings.update', $company, ['retention_months' => $data['retention_months']]);

        return back()->with('ok', __('Paramètres enregistrés.'));
    }

    /** Étapes du pipeline : modèle de l'entreprise (sans offre) ou étapes d'une offre précise. */
    public function stages(Request $request, ?int $offerId = null)
    {
        $offer = $offerId ? JobOffer::findOrFail($offerId) : null;
        // Les lignes vides du formulaire (étapes à ajouter) sont ignorées.
        $request->merge(['stages' => array_values(array_filter($request->input('stages', []), fn ($r) => filled($r['name'] ?? null) || filled($r['id'] ?? null)))]);
        $data = $request->validate([
            'stages' => 'required|array|min:2|max:15',
            'stages.*.id' => 'nullable|integer',
            'stages.*.name' => 'required|string|max:80',
            'stages.*.kind' => 'required|in:screen,phone,test,interview,offer,hired',
            'stages.*.position' => 'required|integer|min:1|max:99',
            'stages.*.scorecard_id' => 'nullable|integer',
            'stages.*.assessment_id' => 'nullable|integer',
            'stages.*.auto_template_id' => 'nullable|integer',
            'stages.*.auto_advance_score' => 'nullable|integer|min:1|max:100',
            'stages.*.remove' => 'nullable|boolean',
        ]);

        $existing = PipelineStage::where('job_offer_id', $offer?->id)->get()->keyBy('id');
        $kept = [];

        foreach ($data['stages'] as $row) {
            $attrs = [
                'name' => $row['name'], 'kind' => $row['kind'], 'position' => $row['position'],
                'scorecard_id' => $row['scorecard_id'] ?: null,
                'assessment_id' => $row['assessment_id'] ?: null,
                'auto_template_id' => $row['auto_template_id'] ?: null,
                'auto_advance_score' => $row['auto_advance_score'] ?: null,
            ];
            $stage = ! empty($row['id']) ? $existing->get($row['id']) : null;

            if ($stage && ! empty($row['remove'])) {
                if ($stage->job_offer_id && Application::where('stage_id', $stage->id)->exists()) {
                    return back()->with('error', __('« :name » contient des candidatures, déplacez-les avant de supprimer l\'étape.', ['name' => $stage->name]));
                }

                continue;
            }
            if ($stage) {
                $stage->update($attrs);
                $kept[] = $stage->id;
            } elseif (empty($row['remove'])) {
                $kept[] = PipelineStage::create($attrs + ['job_offer_id' => $offer?->id])->id;
            }
        }

        foreach ($existing as $stage) {
            if (! in_array($stage->id, $kept, true)) {
                $stage->delete();
            }
        }
        Audit::log('pipeline.update', $offer);

        return back()->with('ok', __('Étapes enregistrées.'));
    }

    /** Vérifie les enregistrements DNS du domaine d'envoi (SPF, DKIM, DMARC). */
    public function domainCheck()
    {
        $company = app('company');
        if (! $company->mail_from) {
            return back()->with('error', __('Renseignez d\'abord l\'adresse d\'envoi des e-mails.'));
        }
        $results = app(DomainCheck::class)->run($company->mail_from, $company->mail_dkim_selector);

        return back()->with('domain_check', $results);
    }
}
