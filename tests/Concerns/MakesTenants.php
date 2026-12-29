<?php

namespace Tests\Concerns;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\JobOffer;
use App\Models\User;
use App\Services\CompanyBootstrap;
use App\Services\PipelineService;
use App\Support\Tenant;
use Illuminate\Support\Str;

trait MakesTenants
{
    protected function makeCompany(string $name, string $plan = 'pro'): Company
    {
        $company = Company::create(['name' => $name, 'slug' => Str::slug($name), 'plan' => $plan]);
        app(CompanyBootstrap::class)->run($company);

        return $company;
    }

    protected function makeUser(Company $company, string $role = 'recruiter'): User
    {
        $user = User::create([
            'company_id' => $company->id,
            'name' => ucfirst($role).' '.Str::random(4),
            'email' => Str::lower(Str::random(8)).'@test.local',
            'password' => 'secret-password-123',
            'role' => $role,
            'calendar_token' => Str::random(40),
        ]);
        app(CompanyBootstrap::class)->defaultHours($user);

        return $user;
    }

    protected function makeOffer(Company $company, string $title = 'Développeur PHP', string $status = 'published'): JobOffer
    {
        return Tenant::within($company->id, function () use ($title, $status) {
            $offer = JobOffer::create([
                'title' => $title, 'slug' => Str::slug($title).'-'.Str::random(4), 'description' => 'Description du poste.',
                'status' => $status, 'published_at' => now(), 'skills' => ['PHP', 'Laravel'], 'location' => 'Casablanca',
            ]);
            app(PipelineService::class)->createStagesFor($offer);

            return $offer;
        });
    }

    protected function makeApplication(JobOffer $offer, array $candidate = []): Application
    {
        return Tenant::within($offer->company_id, function () use ($offer, $candidate) {
            $c = Candidate::create($candidate + ['name' => 'Candidat Test', 'email' => Str::random(6).'@mail.test', 'skills' => ['PHP']]);

            return Application::create([
                'job_offer_id' => $offer->id, 'candidate_id' => $c->id, 'tracking_token' => Str::random(48),
                'applied_at' => now(), 'stage_id' => $offer->stages()->first()->id, 'stage_entered_at' => now(),
            ]);
        });
    }
}
