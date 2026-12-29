<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\Interview;
use App\Models\InterviewParticipant;
use App\Models\Invoice;
use App\Models\JobOffer;
use App\Models\Message;
use App\Models\TalentList;
use App\Models\User;
use App\Services\Billing;
use App\Services\Scheduling\CalendarProvider;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesTenants;
use Tests\TestCase;

class CahierCompletionTest extends TestCase
{
    use MakesTenants;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Tenant::set(null);
    }

    public function test_required_mode_forces_validation_by_an_administrator_before_publication(): void
    {
        $company = $this->makeCompany('Appro');
        $company->update(['approval_mode' => 'required']);
        $offer = $this->makeOffer($company, 'Poste', 'draft');
        $recruiter = $this->makeUser($company, 'recruiter');
        $admin = $this->makeUser($company, 'company_admin');

        $this->actingAs($recruiter)->post(route('offers.status', $offer->id), ['action' => 'publish'])->assertForbidden();
        $this->post(route('offers.status', $offer->id), ['action' => 'request_approval'])->assertRedirect();
        $this->post(route('offers.status', $offer->id), ['action' => 'approve'])->assertForbidden();

        $this->actingAs($admin)->post(route('offers.status', $offer->id), ['action' => 'approve'])->assertRedirect();
        $this->assertSame('published', Tenant::bypass(fn () => JobOffer::find($offer->id))->status);
    }

    public function test_budget_mode_adds_a_budget_validation_step(): void
    {
        $company = $this->makeCompany('Budget');
        $company->update(['approval_mode' => 'budget']);
        $offer = $this->makeOffer($company, 'Poste', 'draft');
        $recruiter = $this->makeUser($company, 'recruiter');
        $admin = $this->makeUser($company, 'company_admin');

        $this->actingAs($recruiter)->post(route('offers.status', $offer->id), ['action' => 'request_approval']);
        $this->actingAs($admin)->post(route('offers.status', $offer->id), ['action' => 'approve'])->assertForbidden();
        $this->post(route('offers.status', $offer->id), ['action' => 'approve_budget'])->assertRedirect();
        $this->assertSame('approved', Tenant::bypass(fn () => JobOffer::find($offer->id))->status);

        $this->actingAs($recruiter)->post(route('offers.status', $offer->id), ['action' => 'publish'])->assertRedirect();
        $this->assertSame('published', Tenant::bypass(fn () => JobOffer::find($offer->id))->status);
    }

    public function test_a_stage_rule_advances_a_strong_application_but_never_to_an_offer_stage(): void
    {
        $company = $this->makeCompany('Auto');
        $offer = $this->makeOffer($company);
        $stages = Tenant::within($company->id, fn () => $offer->stages()->get());
        Tenant::within($company->id, fn () => $stages[0]->update(['auto_advance_score' => 50]));

        $this->post(route('career.apply', [$company->slug, $offer->slug]), [
            'name' => 'Salma Fassi', 'email' => 'salma@mail.test', 'city' => 'Casablanca', 'skills' => 'PHP, Laravel', 'consent' => '1',
        ]);

        $app = Tenant::bypass(fn () => Application::first());
        $this->assertSame($stages[1]->id, $app->stage_id, 'Le score atteint le seuil : passage automatique.');
        $this->assertNull($app->first_response_at, 'Un passage automatique n\'est pas une réponse humaine.');
        $this->assertNotSame('offer', $stages[1]->kind);
    }

    public function test_the_first_human_action_records_the_response_delay(): void
    {
        $company = $this->makeCompany('Delai');
        $offer = $this->makeOffer($company);
        $app = $this->makeApplication($offer);
        $second = $offer->stages()->skip(1)->first();

        $this->actingAs($this->makeUser($company, 'recruiter'))->post(route('applications.move', $app->id), ['stage_id' => $second->id]);

        $this->assertNotNull(Tenant::bypass(fn () => Application::find($app->id))->first_response_at);
    }

    public function test_collegial_decision_moves_to_the_offer_stage(): void
    {
        $company = $this->makeCompany('Decision');
        $offer = $this->makeOffer($company);
        $app = $this->makeApplication($offer);
        $this->actingAs($this->makeUser($company, 'recruiter'))->post(route('applications.decide', $app->id), ['decision' => 'offer', 'note' => 'Unanime'])->assertRedirect();

        $fresh = Tenant::bypass(fn () => Application::with('stage')->find($app->id));
        $this->assertSame('offer', $fresh->decision);
        $this->assertSame('offer', $fresh->stage->kind);
    }

    public function test_support_access_is_read_only_traced_and_needs_a_reason(): void
    {
        $company = $this->makeCompany('Support');
        $offer = $this->makeOffer($company);
        $app = $this->makeApplication($offer);
        $admin = User::create(['name' => 'Service', 'email' => 'svc@test.local', 'password' => 'secret-password-123', 'role' => 'service_admin']);

        $this->actingAs($admin)->post(route('admin.support', $company->id), ['reason' => 'x'])->assertSessionHasErrors('reason');
        $this->post(route('admin.support', $company->id), ['reason' => 'Ticket 1234, anomalie de score'])->assertRedirect(route('dashboard'));

        $this->get(route('applications.show', $app->id))->assertOk();
        $this->post(route('applications.move', $app->id), ['stage_id' => 1])->assertForbidden();

        $actions = Tenant::bypass(fn () => AuditLog::where('company_id', $company->id)->pluck('action')->all());
        $this->assertContains('support.opened', $actions);
        $this->assertContains('support.view', $actions);
    }

    public function test_api_tokens_expire_rotate_and_detect_reuse(): void
    {
        $company = $this->makeCompany('Api');
        $user = $this->makeUser($company, 'company_admin');
        $creds = ['email' => $user->email, 'password' => 'secret-password-123'];

        $this->postJson('/api/v1/auth/token', ['email' => $user->email, 'password' => 'faux'])->assertUnauthorized();
        $first = $this->postJson('/api/v1/auth/token', $creds)->assertOk()->json();
        $this->withToken($first['access_token'])->getJson('/api/v1/me')->assertOk();
        $this->withToken($first['access_token'].'x')->getJson('/api/v1/me')->assertUnauthorized();

        $second = $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $first['refresh_token']])->assertOk()->json();
        $this->assertNotSame($first['refresh_token'], $second['refresh_token']);

        // Le premier jeton de renouvellement est déjà consommé : sa réutilisation révoque toute la famille.
        $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $first['refresh_token']])->assertUnauthorized();
        $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $second['refresh_token']])->assertUnauthorized();
    }

    public function test_external_channels_can_submit_applications_with_provenance(): void
    {
        $company = $this->makeCompany('Canal');
        $offer = $this->makeOffer($company);
        $user = $this->makeUser($company, 'recruiter');
        $user->update(['api_token_hash' => hash('sha256', 'tok-canal'), 'api_token_expires_at' => now()->addDay()]);

        $this->withToken('tok-canal')->postJson('/api/v1/offers/'.$offer->id.'/applications', [
            'name' => 'Imane Tazi', 'email' => 'imane@mail.test', 'skills' => 'PHP', 'source' => 'rekrute', 'consent' => true,
        ])->assertCreated();

        $this->assertSame('rekrute', Tenant::bypass(fn () => Application::first())->source);
    }

    public function test_talent_lists_group_candidates_and_nurture_reaches_only_reachable_ones(): void
    {
        $company = $this->makeCompany('Vivier');
        $recruiter = $this->makeUser($company, 'recruiter');
        $ok = Tenant::within($company->id, fn () => Candidate::create(['name' => 'Joignable', 'email' => 'j@mail.test']));
        $noMail = Tenant::within($company->id, fn () => Candidate::create(['name' => 'Sans mail']));
        $gone = Tenant::within($company->id, fn () => Candidate::create(['name' => 'Anonyme', 'email' => 'a@mail.test', 'anonymized_at' => now()]));

        $this->actingAs($recruiter)->post(route('lists.add'), ['candidate_ids' => [$ok->id, $noMail->id, $gone->id], 'new_name' => 'Devs 2027'])->assertRedirect();
        $list = Tenant::bypass(fn () => TalentList::first());
        $this->assertSame(2, $list->candidates()->count(), 'Un profil anonymisé n\'entre pas dans un vivier.');

        $this->post(route('lists.nurture', $list->id), ['subject' => 'Bonjour {{candidat}}', 'body' => 'Une nouvelle offre vous attend chez {{entreprise}}.'])->assertRedirect();
        $this->assertSame(1, Tenant::bypass(fn () => Message::whereNull('application_id')->count()));
    }

    public function test_candidate_search_uses_the_company_scoped_index(): void
    {
        $a = $this->makeCompany('Index A');
        $b = $this->makeCompany('Index B');
        Tenant::within($a->id, fn () => Candidate::create(['name' => 'Salma A', 'cv_text' => 'Spécialiste xylophoniste confirmée']));
        Tenant::within($b->id, fn () => Candidate::create(['name' => 'Omar B', 'cv_text' => 'Aussi xylophoniste']));

        $this->actingAs($this->makeUser($a, 'recruiter'))->get(route('candidates.index', ['q' => 'xylophoniste']))
            ->assertOk()->assertSee('Salma A')->assertDontSee('Omar B');
    }

    public function test_an_external_calendar_change_flags_a_confirmed_interview(): void
    {
        $company = $this->makeCompany('Conflit');
        $user = $this->makeUser($company, 'recruiter');
        $app = $this->makeApplication($this->makeOffer($company));
        $start = now()->addDays(3)->setTime(10, 0)->utc();

        $interview = Tenant::within($company->id, function () use ($app, $user, $start) {
            $iv = Interview::create(['application_id' => $app->id, 'title' => 'Entretien', 'status' => 'confirmed', 'starts_at' => $start, 'ends_at' => $start->copy()->addHour()]);
            InterviewParticipant::create(['interview_id' => $iv->id, 'user_id' => $user->id, 'required' => true]);

            return $iv;
        });

        $this->app->bind(CalendarProvider::class, fn () => new class($start) implements CalendarProvider
        {
            public function __construct(private Carbon $start) {}

            public function busy(User $user, Carbon $from, Carbon $to, ?int $ignoreInterviewId = null): array
            {
                return [[$this->start->copy()->subMinutes(30), $this->start->copy()->addMinutes(30)]];
            }
        });

        $this->artisan('talenthub:check-conflicts')->assertSuccessful();

        $this->assertNotNull(Tenant::bypass(fn () => Interview::find($interview->id))->conflict_detected_at);
    }

    public function test_recurring_billing_issues_an_invoice_and_moves_the_renewal_date(): void
    {
        $company = $this->makeCompany('Facture', 'pro');
        $company->update(['renews_at' => now()->subDay()->toDateString()]);

        $invoice = app(Billing::class)->invoiceDue($company->fresh());

        $this->assertSame(990, $invoice->amount);
        $this->assertTrue($company->fresh()->renews_at->isFuture());
        $this->assertNull(app(Billing::class)->invoiceDue($company->fresh()), 'Pas de seconde facture avant l\'échéance suivante.');
        $this->assertSame(1, Tenant::bypass(fn () => Invoice::count()));
    }

    public function test_a_candidate_can_message_the_team_and_edit_their_profile_from_the_portal(): void
    {
        $company = $this->makeCompany('Portail');
        $offer = $this->makeOffer($company);
        $app = $this->makeApplication($offer, ['name' => 'Hajar Naciri', 'email' => 'hajar@mail.test']);
        $token = $app->tracking_token;

        $this->post(route('portal.message', $token), ['body' => 'Puis-je décaler mon entretien ?'])->assertRedirect();
        $inbound = Tenant::bypass(fn () => Message::where('direction', 'in')->first());
        $this->assertSame('Puis-je décaler mon entretien ?', $inbound->body);

        $this->put(route('portal.profile', $token), ['city' => 'Rabat', 'skills' => 'PHP, Laravel', 'years_experience' => 4])->assertRedirect();
        $candidate = Tenant::bypass(fn () => Candidate::find($app->candidate_id));
        $this->assertSame('Rabat', $candidate->city);
        $this->assertContains('Laravel', $candidate->skills);

        $this->get(route('portal.show', $token))->assertOk()->assertSee('Puis-je décaler mon entretien ?');
    }
}
