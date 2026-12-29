<?php

namespace App\Console\Commands;

use App\Models\Candidate;
use App\Services\SearchIndex;
use App\Support\Tenant;
use Illuminate\Console\Command;

class ReindexCandidates extends Command
{
    protected $signature = 'talenthub:reindex';

    protected $description = 'Reconstruit l\'index de recherche des candidats';

    public function handle(SearchIndex $index): int
    {
        $n = 0;
        Tenant::bypass(function () use ($index, &$n) {
            Candidate::query()->chunkById(500, function ($chunk) use ($index, &$n) {
                foreach ($chunk as $candidate) {
                    $index->index($candidate);
                    $n++;
                }
            });
        });
        $this->info("$n candidat(s) indexé(s).");

        return self::SUCCESS;
    }
}
