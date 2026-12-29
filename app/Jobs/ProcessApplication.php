<?php

namespace App\Jobs;

use App\Models\Application;
use App\Services\Cv\CvParser;
use App\Services\DuplicateDetector;
use App\Services\Matching\ScoreService;
use App\Services\PipelineService;
use App\Support\SecureStore;
use App\Support\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Analyse du CV puis calcul du score. Échec gracieux : si le CV est illisible, le profil reste saisi à la main. */
class ProcessApplication implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $applicationId) {}

    public function handle(CvParser $parser, ScoreService $scores): void
    {
        $application = Tenant::bypass(fn () => Application::find($this->applicationId));
        if (! $application) {
            return;
        }

        Tenant::within($application->company_id, function () use ($application, $parser, $scores) {
            $candidate = $application->candidate;

            if ($candidate->cv_path && $candidate->cv_status === 'none') {
                $tmp = SecureStore::tempFile($candidate->cv_path, $candidate->cv_ext ?: 'pdf');
                try {
                    $text = $parser->extractText($tmp, $candidate->cv_ext ?: 'pdf');
                } finally {
                    @unlink($tmp);
                }

                if ($text) {
                    $fields = $parser->parse($text);
                    $candidate->cv_text = $text;
                    $candidate->cv_status = 'parsed';
                    $candidate->skills = array_values(array_unique(array_merge($candidate->skills ?? [], $fields['skills'])));
                    $candidate->languages = $candidate->languages ?: $fields['languages'];
                    $candidate->years_experience ??= $fields['years_experience'];
                    $candidate->city ??= $fields['city'];
                    if (! $candidate->phone && $fields['phone']) {
                        $candidate->phone = $fields['phone'];
                        $candidate->phone_norm = DuplicateDetector::normalizePhone($fields['phone']);
                    }
                } else {
                    $candidate->cv_status = 'failed';
                }
                $candidate->save();
            }

            $scores->compute($application->fresh());
            app(PipelineService::class)->advanceByRule($application->fresh());
        });
    }
}
