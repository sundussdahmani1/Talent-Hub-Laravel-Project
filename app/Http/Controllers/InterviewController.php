<?php

namespace App\Http\Controllers;

use App\Jobs\PublishInterviewToCalendars;
use App\Models\Application;
use App\Models\Interview;
use App\Models\InterviewParticipant;
use App\Models\User;
use App\Services\MessageService;
use App\Services\Scheduling\SlotFinder;
use App\Support\Audit;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InterviewController extends Controller
{
    public function index()
    {
        $confirmed = Interview::with('application.candidate', 'application.offer', 'participants.user')
            ->where('status', 'confirmed')->where('starts_at', '>=', now()->subHours(2))->orderBy('starts_at')->get();
        $proposed = Interview::with('application.candidate', 'application.offer', 'slots')
            ->where('status', 'proposed')->latest()->get();

        $safe = fn (Interview $interview) => [
            'id' => $interview->id,
            'title' => $interview->title,
            'starts_at' => $interview->starts_at?->toIso8601String(),
            'ends_at' => $interview->ends_at?->toIso8601String(),
            'mode' => $interview->mode,
            'video_link' => $interview->video_link,
            'application' => [
                'id' => $interview->application->id,
                'candidate' => ['name' => $interview->application->candidate->name],
                'offer' => ['title' => $interview->application->offer->title],
            ],
            'slots' => $interview->relationLoaded('slots')
                ? $interview->slots->map(fn ($slot) => ['id' => $slot->id, 'starts_at' => $slot->starts_at?->toIso8601String()])
                : [],
        ];

        return Inertia::render('Interviews/Index', [
            'confirmed' => $confirmed->map($safe)->values(),
            'proposed' => $proposed->map($safe)->values(),
        ]);
    }

    /** Planification en un geste : le système cherche les créneaux où tous les intervenants obligatoires sont libres. */
    public function store(Request $request, int $applicationId, SlotFinder $finder, MessageService $messages)
    {
        $app = Application::with('candidate', 'offer')->findOrFail($applicationId);
        abort_unless($app->status === 'active', 422);

        $data = $request->validate([
            'title' => 'nullable|string|max:160',
            'mode' => 'required|in:video,onsite',
            'duration_minutes' => 'required|integer|min:15|max:240',
            'participants' => 'required|array|min:1',
            'participants.*' => 'integer',
            'optional' => 'nullable|array',
        ]);

        $team = User::with('availabilities')->where('company_id', app('company')->id)->whereIn('id', $data['participants'])->get();
        if ($team->isEmpty()) {
            return back()->with('error', __('Choisissez au moins un intervenant de votre équipe.'));
        }

        $optionalIds = array_map('intval', $data['optional'] ?? []);
        $required = $team->reject(fn ($u) => in_array($u->id, $optionalIds, true));
        $required = $required->isEmpty() ? $team : $required;

        $slots = $finder->find($required, (int) $data['duration_minutes'], app('company')->timezone);
        if (! $slots) {
            return back()->with('error', __('Aucun créneau commun dans les 14 prochains jours. Ajustez les disponibilités ou retirez un intervenant obligatoire.'));
        }

        $interview = Interview::create([
            'application_id' => $app->id,
            'stage_id' => $app->stage_id,
            'title' => $data['title'] ?: __('Entretien : :job', ['job' => $app->offer->title]),
            'mode' => $data['mode'],
            'duration_minutes' => $data['duration_minutes'],
            'created_by' => $request->user()->id,
        ]);
        foreach ($team as $user) {
            InterviewParticipant::create(['interview_id' => $interview->id, 'user_id' => $user->id, 'required' => $required->contains('id', $user->id)]);
        }
        foreach ($slots as [$start, $end]) {
            $interview->slots()->create(['starts_at' => $start, 'ends_at' => $end]);
        }

        $messages->sendKind($app, 'interview', $request->user());
        Audit::log('interview.proposed', $interview);

        return back()->with('ok', trans_choice('{1} 1 créneau proposé au candidat.|[2,*] :count créneaux proposés au candidat.', count($slots), ['count' => count($slots)]));
    }

    public function repropose(int $id, SlotFinder $finder, MessageService $messages)
    {
        $interview = Interview::with('participants.user.availabilities', 'application')->findOrFail($id);
        $required = $interview->participants->where('required', true)->pluck('user');

        $slots = $finder->find($required, $interview->duration_minutes, app('company')->timezone, 14, 5, $interview->id);
        if (! $slots) {
            return back()->with('error', __('Aucun créneau commun trouvé.'));
        }

        if ($interview->status === 'confirmed') {
            PublishInterviewToCalendars::dispatch($interview->id, 'remove');
        }
        $interview->slots()->delete();
        foreach ($slots as [$start, $end]) {
            $interview->slots()->create(['starts_at' => $start, 'ends_at' => $end]);
        }
        $interview->update(['conflict_detected_at' => null, 'conflict_note' => null, 'status' => 'proposed', 'starts_at' => null, 'ends_at' => null, 'confirmed_at' => null, 'reminder_sent_at' => null]);
        $messages->sendKind($interview->application, 'interview', auth()->user());

        return back()->with('ok', __('Nouveaux créneaux proposés.'));
    }

    public function cancel(int $id)
    {
        $interview = Interview::findOrFail($id);
        if ($interview->status === 'confirmed') {
            PublishInterviewToCalendars::dispatch($interview->id, 'remove');
        }
        $interview->update(['status' => 'cancelled']);
        Audit::log('interview.cancelled', $interview);

        return back()->with('ok', __('Entretien annulé.'));
    }
}
