<?php

namespace App\Jobs;

use App\Models\Candidate;
use App\Services\SearchIndex;
use App\Support\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class IndexCandidate implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $candidateId) {}

    public function handle(SearchIndex $index): void
    {
        $candidate = Tenant::bypass(fn () => Candidate::find($this->candidateId));
        $candidate ? $index->index($candidate) : $index->forget($this->candidateId);
    }
}
