<?php

namespace App\Providers;

use App\Contracts\SignatureProvider;
use App\Jobs\IndexCandidate;
use App\Models\Candidate;
use App\Services\InternalSignature;
use App\Services\Scheduling\AgendaProvider;
use App\Services\Scheduling\CalendarProvider;
use App\Services\SearchIndex;
use App\Services\SkillNormalizer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/helpers.php');

        $this->app->singleton(SkillNormalizer::class);
        $this->app->bind(CalendarProvider::class, AgendaProvider::class);
        $this->app->bind(SignatureProvider::class, InternalSignature::class);
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Index de recherche alimenté de façon asynchrone à chaque modification d'un candidat.
        Candidate::saved(fn ($c) => IndexCandidate::dispatch($c->id)->afterCommit());
        Candidate::deleted(fn ($c) => app(SearchIndex::class)->forget($c->id));
        Paginator::defaultView('vendor.pagination.talenthub');

        // Protection contre le bourrage d'identifiants : 5 essais par minute et par couple e-mail + adresse IP.
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(mb_strtolower((string) $r->input('email')).'|'.$r->ip()));
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(60)->by($r->bearerToken() ? sha1($r->bearerToken()) : $r->ip()));
        RateLimiter::for('api-login', fn (Request $r) => Limit::perMinute(5)->by(mb_strtolower((string) $r->input('email')).'|'.$r->ip()));
        RateLimiter::for('apply', fn (Request $r) => Limit::perMinute((int) config('talenthub.apply_per_minute'))->by($r->ip()));
    }
}
