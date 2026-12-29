<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\ApplicationTransition;
use App\Models\Assessment;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\Criterion;
use App\Models\Interview;
use App\Models\InterviewParticipant;
use App\Models\JobOffer;
use App\Models\User;
use App\Services\CompanyBootstrap;
use App\Services\DuplicateDetector;
use App\Services\Matching\ScoreService;
use App\Services\PipelineService;
use App\Support\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Jeu de démonstration : deux entreprises cloisonnées, un cabinet avec un client,
 * des offres, une soixantaine de candidatures à des étapes variées et un doublon volontaire.
 * Mot de passe de tous les comptes : talenthub-demo
 */
class DemoSeeder extends Seeder
{
    private const PASSWORD = 'talenthub-demo';

    private array $first = ['Yassine', 'Sara', 'Hamza', 'Meryem', 'Omar', 'Salma', 'Anas', 'Imane', 'Mehdi', 'Khadija', 'Reda', 'Zineb', 'Ayoub', 'Nadia', 'Soufiane', 'Hajar', 'Karim', 'Loubna', 'Amine', 'Ghita', 'Walid', 'Safae', 'Badr', 'Houda'];

    private array $last = ['Benali', 'El Idrissi', 'Alaoui', 'Berrada', 'Tazi', 'Chraibi', 'Lahlou', 'Bennani', 'Fassi', 'Ouazzani', 'Mansouri', 'Skalli', 'Rahmouni', 'Cherkaoui', 'Naciri', 'Amrani', 'El Fassi', 'Zniber', 'Kettani', 'Belkadi'];

    private array $cities = ['Casablanca', 'Rabat', 'Marrakech', 'Safi', 'Tanger', 'Fès', 'Agadir', 'Kénitra'];

    public function run(): void
    {
        mt_srand(42);

        User::create(['name' => 'Équipe TalentHub', 'email' => 'admin@talenthub.test', 'password' => self::PASSWORD, 'role' => 'service_admin']);

        $atlas = $this->company('Atlas Digital', 'atlas-digital', 'pro', 'Des produits web utiles, construits à Casablanca et Rabat.');
        $sara = $this->user($atlas, 'Sara Benali', 'sara@atlas.test', 'company_admin');
        $yassine = $this->user($atlas, 'Yassine El Idrissi', 'yassine@atlas.test', 'recruiter');
        $meryem = $this->user($atlas, 'Meryem Alaoui', 'meryem@atlas.test', 'manager');

        $sahara = $this->company('Sahara Logistics', 'sahara-logistics', 'starter', 'Le transport qui tient ses délais.');
        $this->user($sahara, 'Karim Tazi', 'karim@sahara.test', 'company_admin');

        $agency = $this->company('Cap Talents', 'cap-talents', 'business', 'Cabinet de recrutement, Casablanca.', 'agency');
        $this->user($agency, 'Houda Lahlou', 'houda@captalents.test', 'company_admin');
        $client = $this->company('Maroc Énergie', 'maroc-energie', 'business', 'Énergies renouvelables.', 'employer', $agency->id);

        Tenant::within($atlas->id, fn () => $this->fillAtlas($atlas, $sara, $yassine, $meryem));
        Tenant::within($sahara->id, fn () => $this->fillSahara($sahara));
    }

    private function company(string $name, string $slug, string $plan, string $tagline, string $type = 'employer', ?int $agencyId = null): Company
    {
        $company = Company::create([
            'name' => $name, 'slug' => $slug, 'plan' => $plan, 'tagline' => $tagline, 'type' => $type,
            'parent_agency_id' => $agencyId, 'renews_at' => now()->addMonth()->toDateString(),
        ]);
        app(CompanyBootstrap::class)->run($company);

        return $company;
    }

    private function user(Company $company, string $name, string $email, string $role): User
    {
        $user = User::create([
            'company_id' => $company->id, 'name' => $name, 'email' => $email,
            'password' => self::PASSWORD, 'role' => $role, 'calendar_token' => Str::random(40),
        ]);
        app(CompanyBootstrap::class)->defaultHours($user);

        return $user;
    }

    private function offer(string $title, string $description, array $skills, array $criteria, array $extra, User $owner): JobOffer
    {
        $offer = JobOffer::create($extra + [
            'owner_id' => $owner->id, 'title' => $title, 'slug' => Str::slug($title), 'description' => $description,
            'skills' => $skills, 'status' => 'published', 'published_at' => now()->subDays(60),
        ]);
        foreach ($criteria as [$label, $kind, $weight]) {
            Criterion::create(['job_offer_id' => $offer->id, 'label' => $label, 'kind' => $kind, 'skill' => $label, 'weight' => $weight]);
        }
        app(PipelineService::class)->createStagesFor($offer);

        return $offer;
    }

    private function fillAtlas(Company $atlas, User $sara, User $yassine, User $meryem): void
    {
        $dev = $this->offer('Développeur Laravel', "Vous rejoignez l'équipe produit pour construire et faire évoluer notre plateforme de réservation.\n\nVous travaillez avec les designers et le support, vous relisez le code de vos collègues, et vous avez envie de livrer souvent.", ['PHP', 'Laravel', 'MySQL', 'Git'], [['PHP', 'knockout', 5], ['PHP', 'weighted', 8], ['Laravel', 'weighted', 9], ['MySQL', 'weighted', 5], ['Git', 'weighted', 3], ['Docker', 'weighted', 2]], [
            'location' => 'Casablanca', 'contract_type' => 'CDI', 'min_experience' => 2, 'salary_min' => 12000, 'salary_max' => 18000, 'budget_spent' => 4500,
            'screening_questions' => ['Quel projet Laravel récent vous a le plus appris ?'], 'closes_at' => now()->addDays(30),
        ], $yassine);
        $data = $this->offer('Data Analyst', "Vous transformez nos données d'usage en décisions : tableaux de bord, analyses ponctuelles, et quelques modèles prédictifs.", ['Python', 'SQL', 'Power BI'], [['SQL', 'knockout', 5], ['Python', 'weighted', 7], ['SQL', 'weighted', 8], ['Power BI', 'weighted', 5], ['Pandas', 'weighted', 4]], [
            'location' => 'Rabat', 'contract_type' => 'CDI', 'min_experience' => 1, 'salary_min' => 10000, 'salary_max' => 15000, 'budget_spent' => 3000, 'remote' => true,
        ], $yassine);
        $hr = $this->offer('Chargé(e) de recrutement', 'Vous gérez des recrutements de bout en bout pour nos équipes produit et support.', ['Recrutement', 'Communication'], [['Recrutement', 'weighted', 9], ['Communication', 'weighted', 6], ['Excel', 'weighted', 3]], [
            'location' => 'Casablanca', 'contract_type' => 'CDD', 'min_experience' => 2, 'salary_min' => 8000, 'salary_max' => 11000, 'budget_spent' => 1200,
        ], $sara);

        $quiz = Assessment::create(['title' => 'PHP et Laravel : bases', 'duration_minutes' => 20, 'questions' => [
            ['type' => 'qcm', 'text' => 'Quelle commande crée une migration ?', 'options' => ['php artisan make:migration', 'php artisan migrate:create', 'composer make:migration'], 'correct' => [0], 'points' => 2],
            ['type' => 'qcm', 'text' => 'Que fait Eloquent ?', 'options' => ['Un moteur de templates', 'Un ORM', 'Un serveur de files'], 'correct' => [1], 'points' => 2],
            ['type' => 'code', 'text' => 'Écrivez une requête Eloquent qui renvoie les 5 offres les plus récentes.', 'options' => [], 'correct' => [], 'points' => 6],
        ]]);
        foreach ($dev->stages as $stage) {
            if ($stage->kind === 'test') {
                $stage->update(['assessment_id' => $quiz->id]);
            }
        }

        $profiles = [
            'dev' => [['PHP', 'Laravel', 'MySQL', 'Git', 'Docker', 'JavaScript', 'Vue.js'], $dev],
            'dev2' => [['PHP', 'JavaScript', 'React', 'Node.js', 'Git'], $dev],
            'data' => [['Python', 'SQL', 'Pandas', 'Power BI', 'Machine Learning'], $data],
            'hr' => [['Recrutement', 'Communication', 'Excel', 'Gestion de projet'], $hr],
        ];
        $order = ['dev', 'dev', 'dev2', 'data', 'data', 'hr'];
        $sources = ['site_carriere', 'site_carriere', 'rekrute', 'emploi_ma', 'linkedin', 'cooptation'];
        $groups = ['<25', '25-34', '25-34', '35-44', '45+', null, null];

        $used = [];
        for ($i = 0; $i < 62; $i++) {
            [$pool, $offer] = $profiles[$order[$i % count($order)]];
            do {
                $name = $this->first[mt_rand(0, count($this->first) - 1)].' '.$this->last[mt_rand(0, count($this->last) - 1)];
            } while (isset($used[$name]));
            $used[$name] = true;

            $keep = array_values(array_filter($pool, fn () => mt_rand(0, 100) < 72));
            $city = $this->cities[mt_rand(0, count($this->cities) - 1)];
            $years = mt_rand(0, 10) + (mt_rand(0, 1) ? 0.5 : 0);
            $this->makeApplication($offer, $name, $keep, $city, $years, $sources[mt_rand(0, count($sources) - 1)], $groups[mt_rand(0, count($groups) - 1)], mt_rand(2, 85), $i);
        }

        // Doublon volontaire : même personne, deux e-mails, deux candidatures.
        $this->makeApplication($dev, 'Hamza Berrada', ['PHP', 'Laravel', 'MySQL', 'Git'], 'Casablanca', 4, 'rekrute', '25-34', 12, 100, 'hamza.berrada@mail.test', '0661123456');
        $this->makeApplication($hr, 'Berrada Hamza', ['Communication'], 'Casablanca', 4, 'linkedin', '25-34', 9, 101, 'h.berrada@work.test', '0661-123-456');

        // Un entretien confirmé la semaine prochaine, pour que l'agenda ne soit pas vide.
        $app = Application::where('job_offer_id', $dev->id)->where('status', 'active')->orderByDesc('score')->first();
        if ($app) {
            $start = now()->addDays(3)->setTime(10, 0)->utc();
            $iv = Interview::create(['application_id' => $app->id, 'stage_id' => $app->stage_id, 'title' => 'Entretien technique', 'mode' => 'video', 'video_link' => 'https://meet.jit.si/TalentHub-demo', 'duration_minutes' => 60, 'status' => 'confirmed', 'starts_at' => $start, 'ends_at' => $start->copy()->addHour(), 'confirmed_at' => now(), 'created_by' => $yassine->id]);
            foreach ([$yassine, $meryem] as $u) {
                InterviewParticipant::create(['interview_id' => $iv->id, 'user_id' => $u->id, 'required' => true]);
            }
        }
    }

    private function makeApplication(JobOffer $offer, string $name, array $skills, string $city, float $years, string $source, ?string $group, int $daysAgo, int $seed, ?string $email = null, ?string $phone = null): void
    {
        $email ??= Str::slug($name, '.').$seed.'@mail.test';
        $phone ??= '06'.str_pad((string) mt_rand(10000000, 99999999), 8, '0');
        $applied = now()->subDays($daysAgo)->setTime(mt_rand(8, 20), mt_rand(0, 59));

        $cvText = $name."\n".$email.' '.$phone."\n".$city."\nCompétences : ".implode(', ', $skills)."\nExpérience : ".(now()->year - (int) $years).' - présent';
        $candidate = Candidate::create([
            'name' => $name, 'email' => $email, 'phone' => $phone, 'phone_norm' => DuplicateDetector::normalizePhone($phone),
            'city' => $city, 'years_experience' => $years, 'expected_salary' => mt_rand(80, 200) * 100,
            'skills' => $skills, 'cv_text' => $cvText, 'cv_status' => 'parsed', 'languages' => ['Français', 'Arabe', 'Anglais'],
            'fingerprint' => DuplicateDetector::fingerprint($name, $city), 'equity_group' => $group,
            'consent_at' => $applied, 'consent_purpose' => 'Traitement de candidature', 'retention_until' => $applied->copy()->addMonths(24)->toDateString(),
        ]);

        $stages = $offer->stages()->get()->values();
        $reach = $this->pickDepth($stages->count());
        $app = Application::create([
            'job_offer_id' => $offer->id, 'candidate_id' => $candidate->id, 'source' => $source,
            'tracking_token' => Str::random(48), 'applied_at' => $applied, 'stage_id' => $stages[0]->id, 'stage_entered_at' => $applied,
        ]);

        ApplicationTransition::create(['application_id' => $app->id, 'to_stage_id' => $stages[0]->id, 'action' => 'apply', 'created_at' => $applied]);
        $time = $applied->copy();
        for ($s = 1; $s <= $reach; $s++) {
            $spent = mt_rand(1, 6) * 86400 + mt_rand(0, 40000);
            $time = $time->copy()->addSeconds($spent);
            if ($time > now()) {
                break;
            }
            ApplicationTransition::create([
                'application_id' => $app->id, 'from_stage_id' => $stages[$s - 1]->id, 'to_stage_id' => $stages[$s]->id,
                'action' => $stages[$s]->kind === 'hired' ? 'hire' : 'move', 'seconds_in_previous' => $spent, 'created_at' => $time,
            ]);
            $app->stage_id = $stages[$s]->id;
            $app->stage_entered_at = $time;
            if ($stages[$s]->kind === 'hired') {
                $app->status = 'hired';
                $app->hired_at = $time;
                $app->closed_at = $time;
            }
        }
        $app->save();

        app(ScoreService::class)->compute($app->fresh());
        $app = $app->fresh();

        // Une partie des candidatures non abouties est écartée, avec un motif.
        if ($app->status === 'active' && mt_rand(0, 100) < 28) {
            $reasons = array_keys(config('talenthub.rejection_reasons'));
            $reason = $app->knockout_flagged ? 'eliminatoire' : $reasons[mt_rand(0, 5)];
            ApplicationTransition::create(['application_id' => $app->id, 'from_stage_id' => $app->stage_id, 'action' => 'reject', 'note' => $reason, 'created_at' => $time]);
            $app->update(['status' => 'rejected', 'rejection_reason' => $reason, 'closed_at' => $time]);
        }
    }

    /** Profondeur atteinte dans le pipeline : la plupart s'arrêtent tôt, quelques-uns sont embauchés. */
    private function pickDepth(int $stageCount): int
    {
        $r = mt_rand(1, 100);

        return match (true) {
            $r <= 38 => 0,
            $r <= 62 => 1,
            $r <= 78 => 2,
            $r <= 90 => 3,
            $r <= 96 => 4,
            default => $stageCount - 1,
        };
    }

    private function fillSahara(Company $sahara): void
    {
        $owner = User::where('company_id', $sahara->id)->first();
        $offer = $this->offer('Responsable logistique', 'Vous pilotez les tournées et la relation avec les transporteurs partenaires.', ['Gestion de projet', 'Excel'], [['Excel', 'weighted', 5], ['Gestion de projet', 'weighted', 6]], [
            'location' => 'Casablanca', 'contract_type' => 'CDI', 'min_experience' => 3, 'salary_min' => 9000, 'salary_max' => 13000,
        ], $owner);

        for ($i = 0; $i < 6; $i++) {
            $name = $this->first[$i].' '.$this->last[$i + 6];
            $this->makeApplication($offer, $name, ['Excel', 'Gestion de projet'], 'Casablanca', mt_rand(2, 8), 'site_carriere', null, mt_rand(3, 40), 200 + $i);
        }
    }
}
