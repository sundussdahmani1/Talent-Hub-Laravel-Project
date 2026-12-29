<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use App\Models\Interview;
use App\Models\Invoice;
use App\Models\MergeLog;
use App\Models\MessageTemplate;
use App\Models\Scorecard;
use App\Models\Skill;
use App\Models\TalentList;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\MakesTenants;
use Tests\TestCase;

/**
 * Étanchéité sur chaque point d'entrée : l'administrateur de l'entreprise A appelle toutes les routes de l'espace
 * recruteur avec les identifiants de l'entreprise B. Aucune ne doit répondre avec succès ni modifier une donnée de B,
 * et aucune page sans paramètre ne doit laisser fuiter un marqueur de B.
 */
class RouteIsolationSweepTest extends TestCase
{
    use MakesTenants;
    use RefreshDatabase;

    private $a;

    private $b;

    private $adminA;

    private array $ids = [];

    private $companyB;

    private const TABLES = ['job_offers', 'applications', 'candidates', 'interviews', 'assessments', 'message_templates', 'scorecards',
        'users', 'skills', 'talent_lists', 'invoices', 'merge_logs', 'pipeline_stages', 'notes', 'messages', 'evaluations'];

    protected function setUp(): void
    {
        parent::setUp();
        Tenant::set(null);
        $this->a = $this->makeCompany('Atlas Sweep');
        $this->companyB = $this->b = $this->makeCompany('Beta Sweep');
        $this->adminA = $this->makeUser($this->a, 'company_admin');

        $offer = $this->makeOffer($this->b, 'ZZB-Offre');
        $app = $this->makeApplication($offer, ['name' => 'ZZB-Candidat']);

        Tenant::within($this->b->id, function () use ($offer, $app) {
            $assessment = Assessment::create(['title' => 'ZZB-Test', 'duration_minutes' => 10, 'questions' => []]);
            $this->ids = [
                'offerId' => $offer->id, 'offers' => $offer->id,
                'applicationId' => $app->id, 'applications' => $app->id,
                'candidateId' => $app->candidate_id, 'candidates' => $app->candidate_id,
                'interviews' => Interview::create(['application_id' => $app->id, 'title' => 'ZZB-Entretien', 'status' => 'proposed'])->id,
                'tests' => $assessment->id,
                'attemptId' => AssessmentAttempt::create(['application_id' => $app->id, 'assessment_id' => $assessment->id, 'max_score' => 5])->id,
                'templates' => MessageTemplate::first()->id,
                'scorecards' => Scorecard::first()->id,
                'team' => $this->makeUser($this->b)->id,
                'skills' => Skill::create(['name' => 'ZZB-Skill', 'company_id' => $this->b->id])->id,
                'lists' => TalentList::create(['name' => 'ZZB-Vivier'])->id,
                'billing' => Invoice::create(['number' => 'ZZB-1', 'plan' => 'pro', 'period_start' => now(), 'period_end' => now()->addMonth(), 'amount' => 1, 'issued_at' => now()])->id,
                'logId' => MergeLog::create(['kept_id' => $app->candidate_id, 'merged_id' => $app->candidate_id, 'moved_application_ids' => [], 'snapshot' => []])->id,
            ];
        });
        Tenant::set(null);
    }

    private function snapshot(): string
    {
        $out = [];
        foreach (self::TABLES as $table) {
            $out[$table] = DB::table($table)->where($table === 'skills' ? 'company_id' : 'company_id', $this->b->id)->orderBy('id')->get()->toJson();
        }
        $out['attempts'] = DB::table('assessment_attempts')->orderBy('id')->get()->toJson();

        return md5(json_encode($out));
    }

    private function valuesFor(string $name, array $params): ?array
    {
        $prefix = explode('.', $name)[0];
        $values = [];
        foreach ($params as $p) {
            $key = $p === 'id' ? $prefix : $p;
            if (! isset($this->ids[$key])) {
                return null;
            }
            $values[$p] = $this->ids[$key];
        }

        return $values;
    }

    public function test_no_staff_route_can_read_or_change_another_companys_data(): void
    {
        $this->actingAs($this->adminA);
        $before = $this->snapshot();
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (! $name || ! in_array('tenant', $route->gatherMiddleware(), true) || in_array($name, ['files.cv', 'files.note'], true)) {
                continue;
            }
            $params = $route->parameterNames();
            if (! $params) {
                continue;
            }
            $values = $this->valuesFor($name, $params);
            if ($values === null) {
                $this->fail("Route {$name} : paramètre sans jeu de test d'étanchéité.");
            }

            foreach ($route->methods() as $method) {
                if ($method === 'HEAD') {
                    continue;
                }
                $status = $this->call($method, route($name, $values), $this->payloadFor($name))->getStatusCode();
                $this->assertNotSame(200, $status, "{$method} {$name} a répondu 200 avec des identifiants d'une autre entreprise.");
                $this->assertLessThan(500, $status, "{$method} {$name} a provoqué une erreur serveur.");
                $checked++;
            }
        }

        $this->assertGreaterThan(30, $checked, 'Le balayage doit couvrir toutes les routes à paramètre.');
        $this->assertSame($before, $this->snapshot(), 'Une route a modifié des données de l\'entreprise B.');
    }

    public function test_bulk_and_merge_endpoints_ignore_foreign_identifiers(): void
    {
        $this->actingAs($this->adminA);
        $before = $this->snapshot();

        $this->post(route('applications.bulk'), ['ids' => [$this->ids['applications']], 'action' => 'reject', 'reason' => 'profil']);
        $this->post(route('candidates.merge'), ['keep_id' => $this->ids['candidates'], 'dup_id' => $this->ids['candidates'] + 1]);
        $this->post(route('lists.add'), ['candidate_ids' => [$this->ids['candidates']], 'new_name' => 'Vivier A']);

        $this->assertSame($before, $this->snapshot());
    }

    public function test_pages_without_parameters_never_leak_another_companys_markers(): void
    {
        $this->actingAs($this->adminA);

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (! $name || ! in_array('GET', $route->methods(), true) || ! in_array('tenant', $route->gatherMiddleware(), true) || $route->parameterNames()) {
                continue;
            }
            $response = $this->get(route($name));
            $this->assertLessThan(500, $response->getStatusCode(), "GET {$name} a provoqué une erreur serveur.");
            if ($response->getStatusCode() === 200) {
                $response->assertDontSee('ZZB-');
            }
        }
    }

    private function payloadFor(string $name): array
    {
        return match ($name) {
            'applications.move', 'applications.rescore' => ['stage_id' => 1],
            'applications.reject' => ['reason' => 'profil'],
            'applications.decide' => ['decision' => 'reject', 'reason' => 'profil'],
            'applications.adjust' => ['score_adjust' => 5, 'score_adjust_reason' => 'test'],
            'applications.note' => ['body' => 'note'],
            'applications.message' => ['subject' => 's', 'body' => 'b'],
            'applications.offer' => ['offer_letter' => 'lettre'],
            'offers.status' => ['action' => 'close'],
            'offers.update' => ['title' => 'x', 'description' => 'x', 'contract_type' => 'CDI'],
            'candidates.update' => ['city' => 'Hack'],
            'team.update' => ['role' => 'manager'],
            'templates.update' => ['name' => 'x', 'kind' => 'custom', 'subject' => 'x', 'body' => 'x'],
            'scorecards.update' => ['name' => 'x', 'criteria' => 'x | 1'],
            'skills.update' => ['name' => 'Hack'],
            'tests.grade' => ['manual_score' => 1],
            'interviews.store' => ['mode' => 'video', 'duration_minutes' => 30, 'participants' => [1]],
            'evaluations.store' => ['scores' => [1], 'recommendation' => 'yes'],
            'lists.nurture' => ['subject' => 's', 'body' => 'b'],
            default => [],
        };
    }
}
