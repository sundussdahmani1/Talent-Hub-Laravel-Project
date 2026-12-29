<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

final class Antivirus
{
    /** Renvoie false si ClamAV est configuré et refuse le fichier. */
    public static function clean(UploadedFile $file): bool
    {
        $bin = config('talenthub.clamscan');
        if (! $bin) {
            return true;
        }

        exec(escapeshellarg($bin).' --no-summary '.escapeshellarg($file->getRealPath()), $output, $code);

        return $code === 0;
    }
}
