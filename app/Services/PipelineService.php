<?php

namespace App\Services;

use App\Models\Application;
use App\Models\ApplicationTransition;
use App\Models\AssessmentAttempt;
use App\Models\JobOffer;
use App\Models\PipelineStage;
use App\Models\User;
use App\Support\Audit;
use InvalidArgumentException;

class PipelineService
{
    public function __construct(private MessageService $messages) {}

    /** Copie le modèle d'étapes de l'entreprise (ou les étapes par défaut) sur une nouvelle offre. */
    public function createStagesFor(JobOffer $offer): void
    {
        $templates = PipelineStage::whereNull('job_offer_id')->orderBy('position')->get();

        if ($templates->isEmpty()) {
            foreach (config('talenthub.default_stages') as $i => $stage) {
                PipelineStage::create(['job_offer_id' => $offer->id, 'position' => $i + 1] + $stage);
            }

            return;
        }

        foreach ($templates as $template) {
            PipelineStage::create([
                'job_offer_id' => $offer->id,
                'name' => $template->name,
                'kind' => $template->kind,
                'position' => $template->position,
                'scorecard_id' => $template->scorecard_id,
                'assessment_id' => $template->assessment_id,
                'auto_template_id' => $template->auto_template_id,
            ]);
        }
    }

    public function enter(Application $app, PipelineStage $stage, ?User $by = null, ?string $note = null, string $action = 'move'): void
    {
        if ((int) $stage->job_offer_id !== (int) $app->job_offer_id) {
            throw new InvalidArgumentException(__('Cette étape n\'appartient pas à l\'offre de la candidature.'));
        }
        if ($app->status !== 'active' && $action !== 'apply') {
            throw new InvalidArgumentException(__('Cette candidature est clôturée.'));
        }

        $seconds = $app->stage_entered_at ? (int) $app->stage_entered_at->diffInSeconds(now()) : null;

        ApplicationTransition::create([
            'application_id' => $app->id,
            'from_stage_id' => $app->stage_id,
            'to_stage_id' => $stage->id,
            'user_id' => $by?->id,
            'action' => $stage->kind === 'hired' ? 'hire' : $action,
            'note' => $note,
            'seconds_in_previous' => $seconds,
            'created_at' => now(),
        ]);

        $changes = ['stage_id' => $stage->id, 'stage_entered_at' => now()];
        if ($by && $action !== 'apply' && ! $app->first_response_at) {
            $changes['first_response_at'] = now(); // premier geste humain : l'attente du candidat prend fin
        }
        if ($stage->kind === 'hired') {
            $changes += ['status' => 'hired', 'hired_at' => now(), 'closed_at' => now()];
        }
        $app->update($changes);

        if ($action !== 'apply') {
            Audit::log('decision.stage', $app, ['stage' => $stage->name]);
        }

        $this->runAutomations($app->fresh(), $stage, $by);
    }

    public function reject(Application $app, string $reason, ?User $by = null, ?string $note = null, bool $notify = true): void
    {
        ApplicationTransition::create([
            'application_id' => $app->id,
            'from_stage_id' => $app->stage_id,
            'user_id' => $by?->id,
            'action' => 'reject',
            'note' => $reason,
            'seconds_in_previous' => $app->stage_entered_at ? (int) $app->stage_entered_at->diffInSeconds(now()) : null,
            'created_at' => now(),
        ]);

        $app->update([
            'first_response_at' => $app->first_response_at ?? ($by ? now() : null),
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'rejection_note' => $note,
            'closed_at' => now(),
        ]);
        Audit::log('decision.reject', $app, ['reason' => $reason]);

        if ($notify) {
            $this->messages->sendKind($app, 'rejection', $by);
        }
    }

    public function withdraw(Application $app): void
    {
        ApplicationTransition::create([
            'application_id' => $app->id,
            'from_stage_id' => $app->stage_id,
            'action' => 'withdraw',
            'created_at' => now(),
        ]);
        $app->update(['status' => 'withdrawn', 'closed_at' => now()]);
    }

    /**
     * Règle de passage automatique : si l'étape fixe un score minimum et que la candidature l'atteint sans critère
     * éliminatoire signalé, elle avance seule. Jamais vers une étape d'offre ou d'embauche, jamais vers un refus.
     */
    public function advanceByRule(Application $app): void
    {
        for ($i = 0; $i < 5; $i++) {
            $app = $app->fresh();
            if (! $app || $app->status !== 'active' || $app->knockout_flagged) {
                return;
            }
            $stage = $app->stage;
            $score = $app->finalScore();
            if (! $stage || $stage->auto_advance_score === null || $score === null || $score < $stage->auto_advance_score) {
                return;
            }
            $next = PipelineStage::where('job_offer_id', $app->job_offer_id)->where('position', '>', $stage->position)->orderBy('position')->first();
            if (! $next || in_array($next->kind, ['offer', 'hired'], true)) {
                return;
            }
            $this->enter($app, $next, null, __('Passage automatique (score :s)', ['s' => round($score)]));
        }
    }

    /** Règles de passage : modèle de message automatique et test en ligne rattachés à l'étape. */
    private function runAutomations(Application $app, PipelineStage $stage, ?User $by): void
    {
        if ($stage->assessment_id && ! AssessmentAttempt::where('application_id', $app->id)->where('assessment_id', $stage->assessment_id)->exists()) {
            AssessmentAttempt::create(['application_id' => $app->id, 'assessment_id' => $stage->assessment_id]);
            if (! $stage->auto_template_id) {
                $this->messages->sendKind($app, 'test', $by);
            }
        }

        if ($stage->auto_template_id && ($template = $stage->template)) {
            $this->messages->sendTemplate($app, $template, $by);
        }
    }
}
