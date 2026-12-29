<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Interview;
use App\Models\InterviewParticipant;
use App\Services\ApplicationIntake;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\MakesTenants;
use Tests\TestCase;

class ApplyAndPortalTest extends TestCase
{
    use MakesTenants;
    use RefreshDatabase;

    private function payload(array $over = []): array
    {
        return $over + [
            'name' => 'Salma Fassi', 'email' => 'salma@mail.test', 'phone' => '0661234567', 'city' => 'Casablanca',
            'skills' => 'PHP, Laravel', 'years_experience' => 3, 'consent' => '1',
        ];
    }

    public function test_a_candidate_can_apply_without_an_account_and_gets_a_score(): void
    {
        Tenant::set(null);
        $company = $this->makeCompany('Atlas Test');
        $offer = $this->makeOffer($company);

        $response = $this->post(route('career.apply', [$company->slug, $offer->slug]), $this->payload());
        $app = Tenant::bypass(fn () => Application::first());

        $candidate = Tenant::bypass(fn () => Candidate::findOrFail($app->candidate_id));
        $response->assertRedirect(route('candidate.portal', $candidate->portal_token));
        $this->get(route('candidate.portal', $candidate->portal_token))->assertOk()->assertSee('Mes candidatures');
        $this->assertNotNull($app->score, 'Le score est calculé à la réception.');
        $this->assertSame($offer->stages()->first()->id, $app->stage_id);
    }

    public function test_applying_twice_returns_the_existing_application(): void
    {
        Tenant::set(null);
        $company = $this->makeCompany('Atlas Test');
        $offer = $this->makeOffer($company);
        $url = route('career.apply', [$company->slug, $offer->slug]);

        $this->post($url, $this->payload());
        $this->post($url, $this->payload(['name' => 'Salma F.']));

        $this->assertSame(1, Tenant::bypass(fn () => Application::count()));
        $this->assertSame(1, Tenant::bypass(fn () => Candidate::count()));
    }

    public function test_candidate_space_lists_applications_for_the_same_company(): void
    {
        Tenant::set(null);
        $company = $this->makeCompany('Atlas Test');
        $offerOne = $this->makeOffer($company, 'Développeur PHP');
        $offerTwo = $this->makeOffer($company, 'Analyste Données');
        $intake = app(ApplicationIntake::class);
        $first = Tenant::within($company->id, fn () => $intake->submit($offerOne, $this->payload(), null));
        $second = Tenant::within($company->id, fn () => $intake->submit($offerTwo, $this->payload(), null));
        $candidate = $first['application']->candidate;

        $this->assertSame($candidate->id, $second['application']->candidate_id);
        $this->assertSame($candidate->portal_token, $second['application']->candidate->portal_token);
        $this->get(route('candidate.portal', $candidate->portal_token))
            ->assertOk()->assertSee('Développeur PHP')->assertSee('Analyste Données');
    }

    public function test_candidate_space_never_lists_another_companys_applications(): void
    {
        Tenant::set(null);
        $companyA = $this->makeCompany('Atlas Tenant');
        $companyB = $this->makeCompany('Sahara Tenant');
        $offerA = $this->makeOffer($companyA, 'Développeur Atlas');
        $offerB = $this->makeOffer($companyB, 'Analyste Sahara');
        $candidate = Tenant::within($companyA->id, fn () => Candidate::create([
            'name' => 'Candidat Partagé', 'email' => 'same.person@mail.test', 'portal_token' => Str::random(48),
        ]));
        Tenant::within($companyA->id, fn () => Application::create([
            'job_offer_id' => $offerA->id, 'candidate_id' => $candidate->id, 'tracking_token' => Str::random(48),
            'applied_at' => now(), 'stage_id' => $offerA->stages()->first()->id,
        ]));
        $foreignCandidate = Tenant::within($companyB->id, fn () => Candidate::create([
            'name' => 'Candidat Partagé', 'email' => 'same.person@mail.test',
        ]));
        Tenant::within($companyB->id, fn () => Application::create([
            'job_offer_id' => $offerB->id, 'candidate_id' => $foreignCandidate->id, 'tracking_token' => Str::random(48),
            'applied_at' => now(), 'stage_id' => $offerB->stages()->first()->id,
        ]));

        $this->get(route('candidate.portal', $candidate->portal_token))
            ->assertOk()->assertSee('Développeur Atlas')->assertDontSee('Analyste Sahara');
    }

    public function test_consent_is_required_and_the_honeypot_blocks_bots(): void
    {
        Tenant::set(null);
        $company = $this->makeCompany('Atlas Test');
        $offer = $this->makeOffer($company);
        $url = route('career.apply', [$company->slug, $offer->slug]);

        $this->post($url, $this->payload(['consent' => null]))->assertSessionHasErrors('consent');
        $this->post($url, $this->payload(['website' => 'http://spam.test']));

        $this->assertSame(0, Tenant::bypass(fn () => Application::count()));
    }

    public function test_the_tracking_link_only_opens_its_own_application(): void
    {
        Tenant::set(null);
        $company = $this->makeCompany('Atlas Test');
        $app = $this->makeApplication($this->makeOffer($company));

        $this->get(route('portal.show', $app->tracking_token))->assertOk();
        $this->get(route('portal.show', Str::random(48)))->assertNotFound();
    }

    public function test_confirming_a_slot_fails_if_an_intervenant_became_busy(): void
    {
        Tenant::set(null);
        $company = $this->makeCompany('Atlas Test');
        $user = $this->makeUser($company);
        $offer = $this->makeOffer($company);
        $first = $this->makeApplication($offer);
        $second = $this->makeApplication($offer);

        $start = now()->addDays(2)->setTime(9, 0)->utc();
        if ($start->isWeekend()) {
            $start = $start->next('Monday')->setTime(9, 0);
        }
        $make = function ($app) use ($user, $start) {
            return Tenant::within($app->company_id, function () use ($app, $user, $start) {
                $iv = Interview::create(['application_id' => $app->id, 'title' => 'Entretien', 'status' => 'proposed', 'duration_minutes' => 60]);
                InterviewParticipant::create(['interview_id' => $iv->id, 'user_id' => $user->id, 'required' => true]);
                $slot = $iv->slots()->create(['starts_at' => $start, 'ends_at' => $start->copy()->addHour()]);

                return [$iv, $slot];
            });
        };
        [$ivA, $slotA] = $make($first);
        [$ivB, $slotB] = $make($second);

        $this->post(route('portal.slot', $first->tracking_token), ['interview_id' => $ivA->id, 'slot_id' => $slotA->id]);
        $this->post(route('portal.slot', $second->tracking_token), ['interview_id' => $ivB->id, 'slot_id' => $slotB->id]);

        $confirmed = Tenant::bypass(fn () => Interview::where('status', 'confirmed')->count());
        $this->assertLessThanOrEqual(1, $confirmed, 'Le même intervenant ne peut pas être confirmé deux fois sur le même créneau.');
    }
}
