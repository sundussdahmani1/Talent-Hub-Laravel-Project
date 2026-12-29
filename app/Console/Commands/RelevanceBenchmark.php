<?php

namespace App\Console\Commands;

use App\Services\RelevanceReport;
use Illuminate\Console\Command;

/** Rejoue les critères de recette : 500 CV analysés et classés en moins de 10 minutes, retenus dans le premier tiers. */
class RelevanceBenchmark extends Command
{
    protected $signature = 'talenthub:benchmark {--path=database/annotated} {--target=80}';

    protected $description = 'Mesure le temps de traitement et la pertinence du classement sur le jeu annoté';

    public function handle(RelevanceReport $report): int
    {
        $dir = base_path($this->option('path'));
        if (! is_file($dir.'/annotations.json')) {
            $this->error('Jeu annoté introuvable. Lancez d\'abord : php artisan talenthub:make-dataset');

            return self::FAILURE;
        }

        $items = [];
        foreach (json_decode(file_get_contents($dir.'/annotations.json'), true) as $row) {
            $items[] = ['text' => file_get_contents($dir.'/'.$row['file']), 'profile' => $row['profile'], 'retained' => $row['retained'], 'expected' => $row['expected']];
        }

        $r = $report->run($items);
        $okTime = $r['total_seconds'] < 600 && $r['max_cv_seconds'] < 10;
        $okRelevance = ($r['retained_in_top_third'] ?? 0) >= (float) $this->option('target');

        $this->table(['Mesure', 'Valeur'], [
            ['CV analysés et classés', $r['cvs']],
            ['Temps total (cible : moins de 600 s)', $r['total_seconds'].' s'],
            ['Temps moyen par CV / maximum (cible : moins de 10 s)', $r['avg_cv_seconds'].' s / '.$r['max_cv_seconds'].' s'],
            ['Extraction : e-mail / téléphone / ville / expérience', implode(' % / ', $r['field_accuracy']).' %'],
            ['Compétences : précision / rappel', $r['skills_precision'].' % / '.$r['skills_recall'].' %'],
            ['Retenus dans le premier tiers (cible : '.$this->option('target').' %)', ($r['retained_in_top_third'] ?? '-').' %  ('.$r['retained'].' retenus)'],
        ]);
        $this->line('Délai de traitement : '.($okTime ? 'OK' : 'ÉCHEC').' | Pertinence : '.($okRelevance ? 'OK' : 'ÉCHEC'));

        return $okTime && $okRelevance ? self::SUCCESS : self::FAILURE;
    }
}
