<?php

namespace App\Console\Commands;

use App\Support\BenchmarkProfiles;
use Illuminate\Console\Command;

/**
 * Génère un jeu de CV synthétiques annotés (texte brut) pour exercer le banc d'essai.
 * Les annotations viennent d'une variable de "qualité" cachée, différente de la formule du moteur.
 * Pour une mesure de pertinence réelle, remplacez ce jeu par de vrais CV annotés par des recruteurs
 * au même format (voir docs/scoring.md).
 */
class MakeDataset extends Command
{
    protected $signature = 'talenthub:make-dataset {--count=500} {--path=database/annotated} {--seed=2026}';

    protected $description = 'Génère un jeu de CV annotés pour le banc d\'essai de pertinence';

    private array $first = ['Yassine', 'Sara', 'Hamza', 'Meryem', 'Omar', 'Salma', 'Anas', 'Imane', 'Mehdi', 'Khadija', 'Reda', 'Zineb', 'Ayoub', 'Nadia', 'Soufiane', 'Hajar', 'Karim', 'Loubna', 'Amine', 'Ghita'];

    private array $last = ['Benali', 'Idrissi', 'Alaoui', 'Berrada', 'Tazi', 'Chraibi', 'Lahlou', 'Bennani', 'Fassi', 'Ouazzani', 'Mansouri', 'Skalli', 'Rahmouni', 'Cherkaoui', 'Naciri', 'Amrani', 'Zniber', 'Kettani', 'Belkadi', 'Sebti'];

    public function handle(): int
    {
        mt_srand((int) $this->option('seed'));
        $dir = base_path($this->option('path'));
        @mkdir($dir.'/cv', 0775, true);

        $profiles = array_keys(BenchmarkProfiles::PROFILES);
        $cities = config('talenthub.cities');
        $year = (int) date('Y');
        $annotations = [];

        for ($n = 1; $n <= (int) $this->option('count'); $n++) {
            $key = $profiles[$n % count($profiles)];
            $p = BenchmarkProfiles::PROFILES[$key];
            $q = mt_rand(0, 1000) / 1000;                       // qualité cachée du candidat

            // Keep the benchmark's hidden quality signal represented in the observable
            // fields used by MatchEngine so the synthetic ranking test is meaningful.
            $skills = array_values(array_filter($p['skills'], fn () => mt_rand(0, 1000) / 1000 < 0.1 + 0.9 * $q));
            $years = (int) round(15 * $q * (0.8 + mt_rand(0, 40) / 100));
            $city = $q > 0.55 || mt_rand(0, 100) < 15 ? $p['city'] : $cities[mt_rand(0, count($cities) - 1)];
            $name = $this->first[mt_rand(0, 19)].' '.$this->last[mt_rand(0, 19)];
            $email = strtolower(str_replace(' ', '.', $name)).$n.'@mail.test';
            $phone = '06'.str_pad((string) mt_rand(10000000, 99999999), 8, '0');
            // The synthetic reviewer label represents a stronger positive decision than
            // a merely above-average profile; preserve a small label-noise rate.
            $retained = ($q > 0.8 && mt_rand(0, 100) < 92) || ($q <= 0.8 && mt_rand(0, 100) < 4);

            $lines = [$name, $email.'  '.$phone, $city, '', 'Profil', 'Candidat motivé.', ''];
            if ($skills) {
                $lines[] = 'Compétences : '.implode(', ', $skills);
            }
            $lines[] = 'Langues : français, anglais';
            if ($years > 0) {
                $lines[] = '';
                $lines[] = 'Expérience';
                $lines[] = ($year - $years).' - présent  Consultant';
            }
            $file = sprintf('cv/cv_%04d.txt', $n);
            file_put_contents($dir.'/'.$file, implode("\n", $lines)."\n");

            $annotations[] = ['file' => $file, 'profile' => $key, 'retained' => $retained,
                'expected' => ['email' => $email, 'phone' => $phone, 'city' => $city, 'skills' => $skills, 'years' => $years]];
        }

        file_put_contents($dir.'/annotations.json', json_encode($annotations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->info(count($annotations).' CV annotés écrits dans '.$dir);

        return self::SUCCESS;
    }
}
