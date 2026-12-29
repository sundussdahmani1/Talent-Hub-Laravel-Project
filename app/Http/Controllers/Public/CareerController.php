<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\JobOffer;
use App\Services\ApplicationIntake;
use App\Services\JobTitleNormalizer;
use App\Services\OfferFeed;
use App\Services\ProfileImporter;
use App\Support\Antivirus;
use App\Support\SecureStore;
use Illuminate\Http\Request;

class CareerController extends Controller
{
    private const EMPLOYMENT = ['CDI' => 'FULL_TIME', 'CDD' => 'TEMPORARY', 'Stage' => 'INTERN', 'Freelance' => 'CONTRACTOR', 'Alternance' => 'OTHER'];

    public function index(Request $request, string $slug)
    {
        return $this->indexFor($request, app('company'));
    }

    public function indexFor(Request $request, Company $company)
    {
        $offers = JobOffer::published()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', '%'.$request->query('q').'%')->orWhere('normalized_title', 'like', '%'.app(JobTitleNormalizer::class)->normalize($request->query('q')).'%')->orWhere('description', 'like', '%'.$request->query('q').'%')))
            ->when($request->filled('contrat'), fn ($q) => $q->where('contract_type', $request->query('contrat')))
            ->when($request->filled('ville'), fn ($q) => $q->where('location', 'like', '%'.$request->query('ville').'%'))
            ->orderByDesc('published_at')->get();

        $cities = JobOffer::published()->whereNotNull('location')->distinct()->pluck('location');

        return view('career.index', compact('company', 'offers', 'cities'));
    }

    public function show(string $slug, string $offerSlug)
    {
        $company = app('company');
        $offer = JobOffer::published()->where('slug', $offerSlug)->firstOrFail();

        return view('career.show', [
            'company' => $company,
            'offer' => $offer,
            'jsonLd' => $this->jsonLd($company, $offer),
        ]);
    }

    public function apply(Request $request, string $slug, string $offerSlug, ApplicationIntake $intake)
    {
        $company = app('company');
        $offer = JobOffer::published()->where('slug', $offerSlug)->firstOrFail();

        // Champ piège : un robot le remplit, un humain ne le voit pas.
        if ($request->filled('website')) {
            return back();
        }

        // Import de profil (JSON Resume ou vCard) : complète seulement les champs laissés vides.
        if ($request->hasFile('profile')) {
            $request->validate(['profile' => 'file|max:512|mimes:json,vcf,txt']);
            $imported = app(ProfileImporter::class)->fromFile($request->file('profile'));
            $request->merge(array_filter($imported, fn ($v, $k) => blank($request->input($k)), ARRAY_FILTER_USE_BOTH));
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|string|max:30',
            'city' => 'nullable|string|max:80',
            'years_experience' => 'nullable|numeric|min:0|max:60',
            'expected_salary' => 'nullable|integer|min:0',
            'skills' => 'nullable|string|max:1000',
            'cover_letter' => 'nullable|string|max:5000',
            'equity_group' => 'nullable|in:<25,25-34,35-44,45+',
            'answers' => 'nullable|array',
            'answers.*' => 'nullable|string|max:1000',
            'cv' => 'nullable|file|max:'.config('talenthub.upload.max_kb').'|mimes:'.implode(',', config('talenthub.upload.extensions')),
            'consent' => 'accepted',
        ]);

        if (! $request->hasFile('cv') && blank($data['skills'] ?? null)) {
            return back()->withInput()->withErrors(['cv' => __('Joignez votre CV ou indiquez au moins vos compétences principales.')]);
        }
        if ($request->hasFile('cv') && ! Antivirus::clean($request->file('cv'))) {
            return back()->withInput()->withErrors(['cv' => __('Ce fichier a été refusé par l\'analyse antivirus.')]);
        }

        $answers = [];
        foreach ($offer->screening_questions ?? [] as $i => $question) {
            $answers[] = ['question' => $question, 'answer' => $data['answers'][$i] ?? ''];
        }
        $data['answers'] = $answers;

        $data['ref'] = $request->input('ref');
        $result = $intake->submit($offer, $data, $request->file('cv'), (string) $request->input('src', 'site_carriere'));

        return redirect()->route('candidate.portal', $result['application']->candidate->portal_token)
            ->with($result['existing'] ? 'info' : 'ok', $result['existing']
                ? __('Vous aviez déjà postulé à cette offre, voici le suivi de votre candidature.')
                : __('Candidature envoyée. Gardez ce lien : il vous permet de suivre votre dossier sans créer de compte.'));
    }

    public function feedJson(string $slug)
    {
        $company = app('company');

        return response()->json([
            'company' => $company->name,
            'offers' => JobOffer::published()->get()->map(fn ($o) => OfferFeed::item($company, $o))->all(),
        ], 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function feedXml(string $slug)
    {
        $company = app('company');
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><jobs/>');
        $xml->addChild('company', htmlspecialchars($company->name));

        foreach (JobOffer::published()->get() as $offer) {
            $item = OfferFeed::item($company, $offer);
            $node = $xml->addChild('job');
            foreach ($item as $key => $value) {
                $node->addChild($key, htmlspecialchars(is_array($value) ? implode(', ', $value) : (string) $value));
            }
        }

        return response($xml->asXML(), 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public function sitemap(string $slug)
    {
        $company = app('company');
        $urls = JobOffer::published()->get()->map(fn ($o) => '<url><loc>'.e(route('career.show', [$company->slug, $o->slug])).'</loc><lastmod>'.$o->updated_at->toDateString().'</lastmod></url>')->implode('');
        $home = '<url><loc>'.e(route('career.index', $company->slug)).'</loc></url>';

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$home.$urls.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }

    /** Données structurées schema.org/JobPosting pour le référencement. */
    private function jsonLd(Company $company, JobOffer $o): string
    {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => $o->title,
            'description' => nl2br(e($o->description)),
            'datePosted' => optional($o->published_at)->toDateString(),
            'employmentType' => self::EMPLOYMENT[$o->contract_type] ?? 'OTHER',
            'hiringOrganization' => ['@type' => 'Organization', 'name' => $company->name],
            'identifier' => ['@type' => 'PropertyValue', 'name' => $company->name, 'value' => (string) $o->id],
        ];
        if ($o->closes_at) {
            $data['validThrough'] = $o->closes_at->toDateString();
        }
        if ($o->location) {
            $data['jobLocation'] = ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $o->location, 'addressCountry' => 'MA']];
        }
        if ($o->remote) {
            $data['jobLocationType'] = 'TELECOMMUTE';
        }
        if ($o->salary_min || $o->salary_max) {
            $data['baseSalary'] = ['@type' => 'MonetaryAmount', 'currency' => 'MAD', 'value' => array_filter([
                '@type' => 'QuantitativeValue', 'minValue' => $o->salary_min, 'maxValue' => $o->salary_max, 'unitText' => 'MONTH',
            ])];
        }

        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    }

    /** Logo de l'entreprise, stocké chiffré et servi avec un cache navigateur. */
    public function logo(string $slug)
    {
        $company = app('company');
        abort_unless($company->logo_path, 404);

        return response(SecureStore::contents($company->logo_path), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
