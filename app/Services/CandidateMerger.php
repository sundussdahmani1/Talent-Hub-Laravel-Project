<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\MergeLog;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

class CandidateMerger
{
    private const FILLABLE = ['phone', 'phone_norm', 'city', 'years_experience', 'expected_salary', 'education', 'cv_path', 'cv_ext', 'cv_text', 'cv_status'];

    /** Fusionne $dup dans $keep. Réversible grâce au journal de fusion. */
    public function merge(Candidate $keep, Candidate $dup, ?User $by = null): MergeLog
    {
        return DB::transaction(function () use ($keep, $dup, $by) {
            $keepBefore = $keep->only(array_merge(self::FILLABLE, ['skills', 'tags', 'languages']));
            $moved = [];
            $duplicates = [];

            foreach ($dup->applications as $application) {
                $conflict = Application::where('candidate_id', $keep->id)
                    ->where('job_offer_id', $application->job_offer_id)
                    ->where('status', 'active')->exists();

                if ($conflict && $application->status === 'active') {
                    $application->update(['status' => 'duplicate', 'closed_at' => now()]);
                    $duplicates[] = $application->id;
                } else {
                    $application->update(['candidate_id' => $keep->id]);
                    $moved[] = $application->id;
                }
            }

            foreach (self::FILLABLE as $field) {
                if (blank($keep->{$field}) && filled($dup->{$field})) {
                    $keep->{$field} = $dup->{$field};
                }
            }
            $keep->skills = array_values(array_unique(array_merge($keep->skills ?? [], $dup->skills ?? [])));
            $keep->tags = array_values(array_unique(array_merge($keep->tags ?? [], $dup->tags ?? [])));
            $keep->languages = array_values(array_unique(array_merge($keep->languages ?? [], $dup->languages ?? [])));
            $keep->save();

            $dup->update(['merged_into_id' => $keep->id]);

            $log = MergeLog::create([
                'kept_id' => $keep->id,
                'merged_id' => $dup->id,
                'moved_application_ids' => $moved,
                'snapshot' => ['keep_before' => $keepBefore, 'duplicates' => $duplicates],
                'user_id' => $by?->id,
            ]);
            Audit::log('candidate.merge', $keep, ['merged' => $dup->id]);

            return $log;
        });
    }

    public function undo(MergeLog $log): void
    {
        DB::transaction(function () use ($log) {
            Application::whereIn('id', $log->moved_application_ids)->update(['candidate_id' => $log->merged_id]);
            Application::whereIn('id', $log->snapshot['duplicates'] ?? [])->update(['status' => 'active', 'closed_at' => null]);

            $keep = Candidate::find($log->kept_id);
            if ($keep) {
                $keep->forceFill($log->snapshot['keep_before'])->save();
            }
            Candidate::whereKey($log->merged_id)->update(['merged_into_id' => null]);
            $log->update(['undone_at' => now()]);
            Audit::log('candidate.unmerge', $keep, ['restored' => $log->merged_id]);
        });
    }
}
