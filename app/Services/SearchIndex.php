<?php

namespace App\Services;

use App\Models\Candidate;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Index Meilisearch dédié par entreprise, alimenté de façon asynchrone. L'index SQL reste un
 * repli local et permet de reconstruire les index externes.
 */
class SearchIndex
{
    public function index(Candidate $c): void
    {
        if ($c->anonymized_at || $c->merged_into_id) {
            $this->forget($c->id);

            return;
        }

        $content = implode("\n", array_filter([
            $c->name, $c->email, $c->city, implode(' ', $c->skills ?? []), implode(' ', $c->tags ?? []),
            implode(' ', $c->languages ?? []), $c->education, mb_substr((string) $c->cv_text, 0, 20000),
            $c->applications()->with('offer')->get()->pluck('offer.normalized_title')->filter()->implode(' '),
        ]));

        $document = [
            'candidate_id' => (int) $c->id,
            'company_id' => (int) $c->company_id,
            'name' => (string) $c->name,
            'email' => (string) ($c->email ?? ''),
            'city' => (string) ($c->city ?? ''),
            'skills' => implode(' ', $c->skills ?? []),
            'tags' => implode(' ', $c->tags ?? []),
            'languages' => implode(' ', $c->languages ?? []),
            'content' => $content,
        ];

        DB::table('search_documents')->upsert(
            [['company_id' => $c->company_id, 'candidate_id' => $c->id, 'content' => $content, 'updated_at' => now()]],
            ['candidate_id'],
            ['company_id', 'content', 'updated_at']
        );

        if ($this->meiliEnabled()) {
            try {
                $indexPath = '/indexes/'.$this->indexName((int) $c->company_id);
                if ($this->meili()->get($indexPath)->status() === 404) {
                    $created = $this->meili()->retry(3, 500)->post('/indexes', [
                        'uid' => $this->indexName((int) $c->company_id),
                        'primaryKey' => 'candidate_id',
                    ]);
                    if (! $created->successful() && ! in_array($created->status(), [400, 409], true)) {
                        $created->throw();
                    }
                }
                $this->meili()->retry(3, 500)->post('/indexes/'.$this->indexName((int) $c->company_id).'/documents', [$document])->throw();
            } catch (\Throwable $e) {
                Log::warning('Meilisearch candidate indexing failed; SQL fallback retained.', ['candidate_id' => $c->id, 'error' => $e->getMessage()]);
            }
        }
    }

    public function forget(int $candidateId): void
    {
        $companyId = DB::table('search_documents')->where('candidate_id', $candidateId)->value('company_id');
        DB::table('search_documents')->where('candidate_id', $candidateId)->delete();
        if ($companyId && $this->meiliEnabled()) {
            try {
                $this->meili()->retry(3, 500)->delete('/indexes/'.$this->indexName((int) $companyId).'/documents/'.$candidateId)->throw();
            } catch (\Throwable $e) {
                Log::warning('Meilisearch candidate removal failed.', ['candidate_id' => $candidateId, 'error' => $e->getMessage()]);
            }
        }
    }

    /** @return array<int,int> identifiants de candidats de l'entreprise courante */
    public function search(string $query, int $limit = 2000): array
    {
        $companyId = Tenant::id();
        $terms = preg_split('/\s+/', trim($query), -1, PREG_SPLIT_NO_EMPTY);
        if (! $companyId || ! $terms) {
            return [];
        }

        if ($this->meiliEnabled()) {
            try {
                $response = $this->meili()->retry(3, 500)->post('/indexes/'.$this->indexName($companyId).'/search', [
                    'q' => $query,
                    'limit' => min(max($limit, 1), 1000),
                    'attributesToRetrieve' => ['candidate_id'],
                ])->throw()->json('hits', []);
                if (is_array($response)) {
                    return array_values(array_map(fn ($hit) => (int) $hit['candidate_id'], array_filter($response, fn ($hit) => isset($hit['candidate_id']))));
                }
            } catch (\Throwable $e) {
                Log::warning('Meilisearch query failed; using SQL search index.', ['company_id' => $companyId, 'error' => $e->getMessage()]);
            }
        }

        $q = DB::table('search_documents')->where('company_id', $companyId);
        $driver = DB::connection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $boolean = implode(' ', array_map(fn ($t) => '+'.preg_replace('/[^\p{L}\p{N}_]+/u', '', $t).'*', $terms));
            $q->whereRaw('MATCH(content) AGAINST (? IN BOOLEAN MODE)', [$boolean]);
        } elseif ($driver === 'pgsql') {
            $q->whereRaw("to_tsvector('simple', content) @@ plainto_tsquery('simple', ?)", [$query]);
        } else {
            foreach ($terms as $term) {
                $q->where('content', 'like', '%'.$term.'%');
            }
        }

        return $q->limit($limit)->pluck('candidate_id')->map(fn ($id) => (int) $id)->all();
    }

    private function meiliEnabled(): bool
    {
        return (bool) config('talenthub.search.meilisearch.enabled') && filled(config('talenthub.search.meilisearch.host'));
    }

    private function indexName(int $companyId): string
    {
        return config('talenthub.search.meilisearch.index_prefix', 'talenthub_company_').$companyId;
    }

    private function meili()
    {
        $request = Http::baseUrl(rtrim(config('talenthub.search.meilisearch.host'), '/'))
            ->acceptJson()->asJson()->timeout(5);
        $key = config('talenthub.search.meilisearch.key');

        return filled($key) ? $request->withHeader('Authorization', 'Bearer '.$key) : $request;
    }
}
