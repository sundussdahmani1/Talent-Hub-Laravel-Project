<?php

namespace App\Support;

/** Trois fiches de poste de référence pour le jeu de données annoté et le banc d'essai de pertinence. */
final class BenchmarkProfiles
{
    public const PROFILES = [
        'dev' => ['title' => 'Développeur Laravel', 'skills' => ['PHP', 'Laravel', 'MySQL', 'Git', 'Docker', 'JavaScript'], 'min_experience' => 2, 'city' => 'Casablanca'],
        'data' => ['title' => 'Data Analyst', 'skills' => ['Python', 'SQL', 'Pandas', 'Power BI', 'Machine Learning'], 'min_experience' => 1, 'city' => 'Rabat'],
        'rh' => ['title' => 'Chargé de recrutement', 'skills' => ['Recrutement', 'Communication', 'Excel', 'Gestion de projet'], 'min_experience' => 2, 'city' => 'Casablanca'],
    ];
}
