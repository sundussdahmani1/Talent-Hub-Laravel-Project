<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\JobOffer;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\MakesTenants;
use Tests\TestCase;

/** Critère de recette : aucune requête, par aucun point d'entrée, ne renvoie les données d'une autre entreprise. */
class TenantIsolationTest extends TestCase
{
    use MakesTenants;
    use RefreshDatabase;

    private $a;

    private $b;

    private $userA;

    private $offerB;

    private $appB;

    protected function setUp(): void
    {
        parent::setUp();
        Tenant::set(null);
        $this->a = $this->makeCompany('Atlas Test');
        $this->b = $this->makeCompany('Beta Test');
        $this->userA = $this->makeUser($this->a, 'company_admin');
        $this->offerB = $this->makeOffer($this->b, 'Poste confidentiel de B');
        $this->appB = $this->makeApplication($this->offerB, ['name' => 'Candidat de B']);
    }

    public function test_models_are_scoped_to_the_current_tenant(): void
    {
        Tenant::set($this->a->id);
        $this->assertSame(0, JobOffer::count());
        $this->assertNull(JobOffer::find($this->offerB->id));

        Tenant::set($this->b->id);
        $this->assertSame(1, JobOffer::count());
    }

    public function test_staff_cannot_open_another_companys_pages(): void
    {
        $this->actingAs($this->userA);

        $this->get(route('offers.show', $this->offerB->id))->assertNotFound();
        $this->get(route('applications.index', $this->offerB->id))->assertNotFound();
        $this->get(route('applications.show', $this->appB->id))->assertNotFound();
        $this->get(route('candidates.show', $this->appB->candidate_id))->assertNotFound();
        $stageId = Tenant::within($this->b->id, fn () => $this->offerB->stages()->first()->id);
        $this->post(route('applications.move', $this->appB->id), ['stage_id' => $stageId])->assertNotFound();
    }

    public function test_signed_file_links_still_check_the_tenant(): void
    {
        $this->actingAs($this->userA);
        $url = URL::temporarySignedRoute('files.cv', now()->addMinutes(5), ['id' => $this->appB->candidate_id]);

        $this->get($url)->assertNotFound();
    }

    public function test_candidate_search_never_lists_other_companies(): void
    {
        $this->actingAs($this->userA);

        $this->get(route('candidates.index', ['q' => 'Candidat de B']))
            ->assertOk()->assertDontSee(Tenant::within($this->b->id, fn () => Candidate::find($this->appB->candidate_id)->email));
    }

    public function test_api_only_returns_the_tokens_company(): void
    {
        $token = 'test-token-'.str_repeat('x', 30);
        $this->userA->update(['api_token_hash' => hash('sha256', $token), 'api_token_expires_at' => now()->addDay()]);
        $offerA = $this->makeOffer($this->a, 'Poste de A');

        $response = $this->withToken($token)->getJson('/api/v1/offers')->assertOk();
        $titles = collect($response->json('data'))->pluck('title');

        $this->assertTrue($titles->contains('Poste de A'));
        $this->assertFalse($titles->contains('Poste confidentiel de B'));
        $this->withToken($token)->getJson('/api/v1/offers/'.$this->offerB->id)->assertNotFound();
        $this->flushHeaders()->getJson('/api/v1/offers')->assertUnauthorized();
    }

    public function test_career_site_shows_only_its_own_offers(): void
    {
        $this->makeOffer($this->a, 'Poste public de A');

        $this->get(route('career.index', $this->a->slug))->assertOk()->assertSee('Poste public de A')->assertDontSee('Poste confidentiel de B');
        $this->get(route('career.show', [$this->a->slug, $this->offerB->slug]))->assertNotFound();
    }

    public function test_candidate_model_is_scoped_too(): void
    {
        Tenant::set($this->a->id);
        $this->assertSame(0, Candidate::count());
    }
}
