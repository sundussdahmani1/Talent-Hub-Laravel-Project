<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class BenchmarkSearch extends Command
{
    protected $signature = 'talenthub:benchmark-search {--count=5000000} {--sample=100} {--batch=1000} {--wait-seconds=21600} {--cleanup}';

    protected $description = 'Seeds an isolated synthetic Meilisearch index and measures search latency.';

    public function handle(): int
    {
        $host = rtrim((string) config('talenthub.search.meilisearch.host'), '/');
        $key = (string) config('talenthub.search.meilisearch.key');
        if (! config('talenthub.search.meilisearch.enabled') || blank($host) || blank($key)) {
            $this->error('Enable Meilisearch and configure MEILISEARCH_KEY before running this benchmark.');

            return self::FAILURE;
        }

        $client = Http::baseUrl($host)->withToken($key)->acceptJson()->asJson()->timeout(60);
        $index = 'talenthub_benchmark_company_'.(int) (config('app.benchmark_company_id', 0));
        $created = false;
        $count = max(1, (int) $this->option('count'));
        $batchSize = max(100, min(5000, (int) $this->option('batch')));

        try {
            $existing = $client->get('/indexes/'.$index);
            if ($existing->successful()) {
                $this->error('Benchmark index already exists. Remove it first or use --cleanup after a prior run.');

                return self::FAILURE;
            }
            $creation = $client->post('/indexes', ['uid' => $index, 'primaryKey' => 'candidate_id'])->throw()->json();
            $created = true;
            $this->waitForTask($client, (int) $creation['taskUid']);
            $this->info('Index created. Loading '.$count.' synthetic documents...');

            $lastTask = null;
            for ($offset = 1; $offset <= $count; $offset += $batchSize) {
                $documents = [];
                $end = min($count, $offset + $batchSize - 1);
                for ($id = $offset; $id <= $end; $id++) {
                    $documents[] = [
                        'candidate_id' => $id,
                        'name' => 'Candidate '.$id,
                        'city' => $id % 2 ? 'Casablanca' : 'Rabat',
                        'skills' => $id % 3 ? 'software engineer php laravel mysql' : 'data analyst python sql',
                        'content' => 'Candidate '.$id.' professional software engineer PHP Laravel database analytics',
                    ];
                }
                $task = $client->post('/indexes/'.$index.'/documents', $documents)->throw()->json();
                $lastTask = (int) $task['taskUid'];
                $this->output->write(sprintf("\rQueued %s / %s", number_format($end), number_format($count)));
            }
            $this->newLine();
            if ($lastTask !== null) {
                $this->waitForTask($client, $lastTask);
            }

            $samples = [];
            for ($i = 0; $i < max(1, (int) $this->option('sample')); $i++) {
                $start = hrtime(true);
                $client->post('/indexes/'.$index.'/search', ['q' => 'software engineer', 'limit' => 20])->throw();
                $samples[] = (hrtime(true) - $start) / 1_000_000;
            }
            sort($samples);
            $p95 = $samples[(int) floor((count($samples) - 1) * 0.95)];
            $max = max($samples);
            $this->table(['Measure', 'Value'], [
                ['Synthetic documents indexed', number_format($count)],
                ['Search samples', count($samples)],
                ['p95 search latency (target <800 ms)', round($p95, 2).' ms'],
                ['Maximum search latency', round($max, 2).' ms'],
                ['Result', $p95 < 800 ? 'PASS (latency only)' : 'FAIL'],
            ]);
            $this->warn('Synthetic documents validate engine latency only; they do not measure ranking relevance or full application request time.');

            return $p95 < 800 ? self::SUCCESS : self::FAILURE;
        } catch (\Throwable $exception) {
            $this->error('Meilisearch benchmark failed: '.$exception->getMessage());

            return self::FAILURE;
        } finally {
            if ($created && $this->option('cleanup')) {
                $client->delete('/indexes/'.$index);
            }
        }
    }

    private function waitForTask($client, int $taskUid): void
    {
        $deadline = time() + max(60, (int) $this->option('wait-seconds'));
        do {
            $task = $client->get('/tasks/'.$taskUid)->throw()->json();
            if (($task['status'] ?? null) === 'succeeded') {
                return;
            }
            if (($task['status'] ?? null) === 'failed') {
                throw new RuntimeException($task['error']['message'] ?? 'Meilisearch task failed.');
            }
            usleep(250_000);
        } while (time() < $deadline);

        throw new RuntimeException('Timed out while waiting for Meilisearch task '.$taskUid.'.');
    }
}
