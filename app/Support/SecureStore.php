<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Stockage privé et chiffré au repos (AES-256 via la clé de l'application). */
final class SecureStore
{
    public static function put(UploadedFile $file, string $dir): string
    {
        $path = trim($dir, '/').'/'.Str::uuid().'.enc';
        Storage::disk(config('talenthub.disk', 'local'))->put($path, Crypt::encrypt(file_get_contents($file->getRealPath()), false));

        return $path;
    }

    public static function contents(string $path): string
    {
        return Crypt::decrypt(Storage::disk(config('talenthub.disk', 'local'))->get($path), false);
    }

    public static function tempFile(string $path, string $ext): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'th').'.'.$ext;
        file_put_contents($tmp, self::contents($path));

        return $tmp;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(config('talenthub.disk', 'local'))->delete($path);
        }
    }
}
