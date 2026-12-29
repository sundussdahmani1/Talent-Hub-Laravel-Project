<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;

/** Référentiel de compétences avec synonymes (extensible depuis la table `skills`). */
class SkillSeeder extends Seeder
{
    public function run(): void
    {
        $skills = [
            ['PHP', ['php8', 'php 8', 'php7'], 'Développement'],
            ['Laravel', ['eloquent', 'blade'], 'Développement'],
            ['Symfony', ['doctrine'], 'Développement'],
            ['JavaScript', ['js', 'ecmascript', 'es6'], 'Développement'],
            ['TypeScript', ['ts'], 'Développement'],
            ['Vue.js', ['vue', 'vuejs', 'vue 3', 'pinia'], 'Développement'],
            ['React', ['reactjs', 'react.js', 'redux'], 'Développement'],
            ['Node.js', ['node', 'nodejs', 'express'], 'Développement'],
            ['HTML', ['html5'], 'Développement'],
            ['CSS', ['css3', 'sass', 'tailwind'], 'Développement'],
            ['SQL', ['requêtes sql'], 'Données'],
            ['MySQL', ['mariadb'], 'Données'],
            ['PostgreSQL', ['postgres', 'postgresql'], 'Données'],
            ['MongoDB', ['mongo'], 'Données'],
            ['Redis', [], 'Données'],
            ['Python', ['python3'], 'Données'],
            ['Pandas', ['numpy'], 'Données'],
            ['Machine Learning', ['apprentissage automatique', 'ml', 'scikit-learn', 'deep learning'], 'Données'],
            ['Power BI', ['powerbi'], 'Données'],
            ['Tableau', ['tableau software'], 'Données'],
            ['Excel', ['microsoft excel', 'tableur'], 'Bureautique'],
            ['Docker', ['conteneurs', 'containers', 'docker compose'], 'Infrastructure'],
            ['Git', ['github', 'gitlab', 'versionnage'], 'Infrastructure'],
            ['Linux', ['ubuntu', 'debian', 'bash'], 'Infrastructure'],
            ['CI/CD', ['intégration continue', 'github actions', 'jenkins'], 'Infrastructure'],
            ['API REST', ['rest', 'restful', 'api rest', 'openapi'], 'Développement'],
            ['Java', ['spring', 'spring boot'], 'Développement'],
            ['C#', ['.net', 'dotnet', 'asp.net'], 'Développement'],
            ['Gestion de projet', ['project management', 'scrum', 'agile', 'kanban', 'chef de projet'], 'Management'],
            ['Recrutement', ['sourcing', 'talent acquisition', 'chasse de profils'], 'Ressources humaines'],
            ['Communication', ['relation client', 'rédaction'], 'Transverse'],
            ['Marketing digital', ['seo', 'sea', 'community management', 'réseaux sociaux'], 'Marketing'],
            ['Comptabilité', ['comptable', 'bilan', 'fiscalité'], 'Finance'],
            ['Négociation', ['vente', 'prospection commerciale'], 'Commercial'],
        ];

        foreach ($skills as [$name, $synonyms, $category]) {
            Skill::updateOrCreate(['name' => $name], ['synonyms' => $synonyms, 'category' => $category]);
        }
    }
}
