<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Interview;
use App\Models\JobOffer;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;

class Reports
{
    private const KIND_ORDER = ['screen', 'phone', 'test', 'interview', 'offer', 'hired'];

    private const KIND_LABEL = [
        'screen' => 'Tri', 'phone' => 'Entretien téléphonique', 'test' => 'Test',
        'interview' => 'Entretiens', 'offer' => 'Offre', 'hired' => 'Embauche',
    ];

    public function dashboard(): array
    {
        $companyId = Tenant::id();

        $hired = Application::where('status', 'hired')->get(['applied_at', 'hired_at']);
        $avgDays = $hired->isEmpty() ? null : round($hired->avg(fn ($a) => $a->applied_at->diffInDays($a->hired_at)), 1);
        $hires = $hired->count();

        $answered = Application::whereNotNull('first_response_at')->get(['applied_at', 'first_response_at']);
        $avgResponse = $answered->isEmpty() ? null : round($answered->avg(fn ($a) => $a->applied_at->diffInMinutes($a->first_response_at)) / 60, 1);
        $awaiting = Application::where('status', 'active')->whereNull('first_response_at')
            ->where('applied_at', '<', now()->subDays(config('talenthub.response_sla_days')))->count();

        $cost = null;
        if ($hires > 0) {
            $spent = JobOffer::whereHas('applications', fn ($q) => $q->where('status', 'hired'))->sum('budget_spent');
            $cost = (int) round($spent / $hires);
        }

        return [
            'kpis' => [
                'active_applications' => Application::where('status', 'active')->count(),
                'open_offers' => JobOffer::where('status', 'published')->count(),
                'interviews_week' => Interview::where('status', 'confirmed')
                    ->whereBetween('starts_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
                'avg_days_to_hire' => $avgDays,
                'hires' => $hires,
                'cost_per_hire' => $cost,
                'avg_response_hours' => $avgResponse,
                'awaiting_response' => $awaiting,
            ],
            'funnel' => $this->funnel($companyId),
            'stage_times' => $this->stageTimes($companyId),
            'sources' => $this->sources(),
            'load' => $this->load($companyId),
            'weekly' => $this->weekly(),
        ];
    }

    private function funnel(int $companyId): array
    {
        $rows = DB::table('application_transitions as t')
            ->join('applications as a', 'a.id', '=', 't.application_id')
            ->join('pipeline_stages as s', 's.id', '=', 't.to_stage_id')
            ->where('a.company_id', $companyId)
            ->select('t.application_id', 's.kind')->get();

        $reached = [];
        foreach ($rows as $row) {
            $rank = array_search($row->kind, self::KIND_ORDER, true);
            if ($rank !== false) {
                $reached[$row->application_id] = max($reached[$row->application_id] ?? 0, $rank);
            }
        }

        $total = Application::count();
        $funnel = [['label' => 'Candidatures reçues', 'count' => $total]];
        foreach (self::KIND_ORDER as $rank => $kind) {
            $funnel[] = ['label' => self::KIND_LABEL[$kind], 'count' => count(array_filter($reached, fn ($r) => $r >= $rank))];
        }

        return $funnel;
    }

    private function stageTimes(int $companyId): array
    {
        return DB::table('application_transitions as t')
            ->join('applications as a', 'a.id', '=', 't.application_id')
            ->join('pipeline_stages as s', 's.id', '=', 't.from_stage_id')
            ->where('a.company_id', $companyId)->whereNotNull('t.seconds_in_previous')
            ->groupBy('s.name')
            ->selectRaw('s.name as name, avg(t.seconds_in_previous) / 86400 as days')
            ->orderByDesc('days')->get()
            ->map(fn ($r) => ['name' => $r->name, 'days' => round((float) $r->days, 1)])->all();
    }

    private function sources(): array
    {
        return Application::query()
            ->selectRaw("source, count(*) as total, sum(case when status = 'hired' then 1 else 0 end) as hires")
            ->groupBy('source')->orderByDesc('total')->get()
            ->map(fn ($r) => [
                'label' => config('talenthub.sources.'.$r->source, $r->source),
                'total' => (int) $r->total, 'hires' => (int) $r->hires,
            ])->all();
    }

    private function load(int $companyId): array
    {
        return DB::table('applications as a')
            ->join('job_offers as o', 'o.id', '=', 'a.job_offer_id')
            ->join('users as u', 'u.id', '=', 'o.owner_id')
            ->where('a.company_id', $companyId)->where('a.status', 'active')
            ->groupBy('u.id', 'u.name')
            ->selectRaw('u.name as name, count(*) as total')
            ->orderByDesc('total')->get()
            ->map(fn ($r) => ['name' => $r->name, 'total' => (int) $r->total])->all();
    }

    private function weekly(): array
    {
        $start = now()->startOfWeek()->subWeeks(11);
        $apps = Application::where('applied_at', '>=', $start)->get(['applied_at']);

        $weeks = [];
        for ($i = 0; $i < 12; $i++) {
            $from = $start->copy()->addWeeks($i);
            $weeks[] = [
                'label' => $from->format('d/m'),
                'count' => $apps->filter(fn ($a) => $a->applied_at >= $from && $a->applied_at < $from->copy()->addWeek())->count(),
            ];
        }

        return $weeks;
    }
}
