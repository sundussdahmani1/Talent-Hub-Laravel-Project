<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Note;
use App\Support\Audit;
use App\Support\SecureStore;

/** Téléchargements par liens signés à durée limitée. L'entreprise courante est vérifiée à chaque fois. */
class FileController extends Controller
{
    public function cv(int $id)
    {
        $candidate = Candidate::findOrFail($id);
        abort_unless($candidate->cv_path && str_starts_with($candidate->cv_path, 'cv/'.app('company')->id.'/'), 404);
        Audit::log('file.cv_download', $candidate);

        return response(SecureStore::contents($candidate->cv_path), 200, [
            'Content-Type' => $candidate->cv_ext === 'pdf' ? 'application/pdf' : 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="cv-'.$candidate->id.'.'.$candidate->cv_ext.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function note(int $id)
    {
        $note = Note::findOrFail($id);
        abort_unless($note->attachment_path && str_starts_with($note->attachment_path, 'notes/'.app('company')->id.'/'), 404);
        Audit::log('file.note_download', $note);

        return response(SecureStore::contents($note->attachment_path), 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.addslashes($note->attachment_name ?: 'piece-jointe').'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
