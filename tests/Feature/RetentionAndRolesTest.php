<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Candidate;
use App\Services\Retention;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\MakesTenants;
use Tests\TestCase;

class RetentionAndRolesTest extends TestCase
{
    use MakesTenants;
    use RefreshDatabase;

    public function test_expired_candidates_are_anonymised_but_statistics_survive(): void
    {
        Tenant::set(null);
        $company = $this->makeCompany('Atlas Test');
        $offer = $this->makeOffer($company);
        $portalToken = Str::random(48);
        $app = $this->makeApplication($offer, ['name' => 'Imane Tazi', 'email' => 'imane@mail.test', 'portal_token' => $portalToken, 'retention_until' => now()->subDay()->toDateString()]);
        Tenant::within($company->id, fn () => Application::whereKey($app->id)->update(['status' => 'rejected', 'source' => 'linkedin']));

        $count = app(Retention::class)->purge();

        $this->assertSame(1, $count);
        $candidate = Tenant::bypass(fn () => Candidate::find($app->candidate_id));
        $this->assertNull($candidate->email);
        $this->assertStringStartsWith('Candidat anonymisé', $candidate->name);
        $this->assertNotNull($candidate->anonymized_at);
        $this->assertNull($candidate->portal_token);
        $this->get(route('candidate.portal', $portalToken))->assertNotFound();

        $kept = Tenant::bypass(fn () => Application::find($app->id));
        $this->assertSame('linkedin', $kept->source, 'La candidature reste pour les statistiques agrégées.');
        $this->assertNotSame($app->tracking_token, $kept->tracking_token, 'L\'ancien lien de suivi est invalidé.');
    }

    public function test_candidates_with_an_active_application_are_not_purged(): void
    {
        Tenant::set(null);
        $company = $this->makeCompany('Atlas Test');
        $app = $this->makeApplication($this->makeOffer($company), ['retention_until' => now()->subDay()->toDateString()]);

        $this->assertSame(0, app(Retention::class)->purge());
        $this->assertNull(Tenant::bypass(fn () => Candidate::find($app->candidate_id))->anonymized_at);
    }

    public function test_a_manager_cannot_move_or_reject_candidates_but_a_recruiter_can(): void
    {
        Tenant::set(null);
        $company = $this->makeCompany('Atlas Test');
        $offer = $this->makeOffer($company);
        $app = $this->makeApplication($offer);
        $second = $offer->stages()->skip(1)->first();

        $this->actingAs($this->makeUser($company, 'manager'));
        $this->post(route('applications.move', $app->id), ['stage_id' => $second->id])->assertForbidden();
        $this->post(route('applications.reject', $app->id), ['reason' => 'profil'])->assertForbidden();

        $this->actingAs($this->makeUser($company, 'recruiter'));
        $this->post(route('applications.move', $app->id), ['stage_id' => $second->id])->assertRedirect();
        $this->assertSame($second->id, Tenant::bypass(fn () => Application::find($app->id))->stage_id);
    }

    public function test_evaluations_of_colleagues_stay_hidden_until_one_submits_their_own(): void
    {
        Tenant::set(null);
        $company = $this->makeCompany('Atlas Test');
        $offer = $this->makeOffer($company);
        $app = $this->makeApplication($offer);
        $interviewStage = $offer->stages()->where('kind', 'interview')->first();
        Tenant::within($company->id, fn () => Application::whereKey($app->id)->update(['stage_id' => $interviewStage->id]));

        $alice = $this->makeUser($company, 'recruiter');
        $bob = $this->makeUser($company, 'manager');

        $this->actingAs($alice)->post(route('evaluations.store', $app->id), ['scores' => [4, 4, 4, 4], 'recommendation' => 'yes', 'comment' => 'Avis secret de Alice'])->assertRedirect();

        $this->actingAs($bob)->get(route('applications.show', $app->id))->assertOk()->assertDontSee('Avis secret de Alice');

        $this->actingAs($bob)->post(route('evaluations.store', $app->id), ['scores' => [3, 3, 3, 3], 'recommendation' => 'no'])->assertRedirect();
        $this->actingAs($bob)->get(route('applications.show', $app->id))->assertSee('Avis secret de Alice');
    }
}
