<?php

/**
 * Copie TalentHub dans un projet Laravel 11 ou 12 tout neuf.
 * Usage : php install.php /chemin/vers/votre-projet-laravel
 */
if ($argc < 2) {
    fwrite(STDERR, "Usage : php install.php /chemin/vers/projet-laravel\n");
    exit(1);
}

$target = rtrim($argv[1], '/\\');
if (! is_file($target.'/artisan')) {
    fwrite(STDERR, "Ce dossier ne ressemble pas à un projet Laravel (fichier artisan introuvable).\n");
    exit(1);
}

$source = __DIR__;
$skip = ['install.php', 'README.md', '.git'];
$replaced = [];

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    $relative = ltrim(str_replace($source, '', $file->getPathname()), '/\\');
    if (in_array(explode(DIRECTORY_SEPARATOR, $relative)[0], $skip, true) || in_array($relative, $skip, true)) {
        continue;
    }
    $dest = $target.'/'.$relative;
    if (! is_dir(dirname($dest))) {
        mkdir(dirname($dest), 0775, true);
    }
    if (is_file($dest) && md5_file($dest) !== md5_file($file->getPathname())) {
        $replaced[] = $relative;
    }
    copy($file->getPathname(), $dest);
}

echo "Fichiers copiés dans $target\n";
if ($replaced) {
    echo "Fichiers Laravel remplacés par ceux de TalentHub :\n  - ".implode("\n  - ", $replaced)."\n";
}
echo "\nÉtapes suivantes :\n  cd $target\n  composer require smalot/pdfparser\n  php artisan migrate --seed\n  php artisan serve\n";
