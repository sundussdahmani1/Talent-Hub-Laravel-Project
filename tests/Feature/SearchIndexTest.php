<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Services\SearchIndex;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesTenants;
use Tests\TestCase;

class SearchIndexTest extends TestCase
{
    use MakesTenants;
    use RefreshDatabase;

    public function test_meilisearch_index_is_company_scoped_and_search_returns_candidate_ids(): void
    {
        config(['talenthub.search.meilisearch.enabled' => false]);
        $company = $this->makeCompany('Atlas Search');
        $candidate = Tenant::within($company->id, fn () => Candidate::create([
            'name' => 'Candidate Search', 'email' => 'search@example.test', 'skills' => ['Vue', 'TypeScript'],
        ]));
        config([
            'talenthub.search.meilisearch.enabled' => true,
            'talenthub.search.meilisearch.host' => 'http://meili.test',
            'talenthub.search.meilisearch.key' => 'test-secret',
        ]);
        Http::fake(function (Request $request) use ($candidate) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            if ($request->method() === 'GET' && str_contains($path, '/indexes/talenthub_company_')) {
                return Http::response([], 404);
            }
            if ($path === '/indexes') {
                return Http::response(['taskUid' => 1], 202);
            }
            if (str_ends_with($path, '/documents')) {
                return Http::response(['taskUid' => 2], 202);
            }
            if (str_ends_with($path, '/search')) {
                return Http::response(['hits' => [['candidate_id' => $candidate->id]]]);
            }

            return Http::response([], 404);
        });

        Tenant::within($company->id, fn () => app(SearchIndex::class)->index($candidate));
        $ids = Tenant::within($company->id, fn () => app(SearchIndex::class)->search('Vue'));

        $this->assertSame([$candidate->id], $ids);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'talenthub_company_'.$company->id)
            && str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/documents'));
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer test-secret'));
    }
}
