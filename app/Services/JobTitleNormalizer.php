<?php

namespace App\Services;

use Illuminate\Support\Str;

/** Canonical form used to match equivalent French and English job-title variants. */
class JobTitleNormalizer
{
    private const CANONICAL = [
        'full stack developer' => 'Développeur Full Stack',
        'fullstack developer' => 'Développeur Full Stack',
        'developpeur full stack' => 'Développeur Full Stack',
        'developpeuse full stack' => 'Développeur Full Stack',
        'frontend developer' => 'Développeur Front End',
        'front end developer' => 'Développeur Front End',
        'developpeur front end' => 'Développeur Front End',
        'backend developer' => 'Développeur Back End',
        'back end developer' => 'Développeur Back End',
        'developpeur back end' => 'Développeur Back End',
        'software engineer' => 'Ingénieur logiciel',
        'ingenieur logiciel' => 'Ingénieur logiciel',
        'data scientist' => 'Data Scientist',
        'scientist data' => 'Data Scientist',
        'data analyst' => 'Data Analyst',
        'analyste de donnees' => 'Data Analyst',
        'human resources manager' => 'Responsable ressources humaines',
        'responsable rh' => 'Responsable ressources humaines',
        'chef de projet' => 'Chef de projet',
        'project manager' => 'Chef de projet',
        'product manager' => 'Product Manager',
    ];

    public function normalize(?string $title): string
    {
        $title = trim(preg_replace('/\s+/u', ' ', (string) $title) ?? '');
        $key = mb_strtolower(trim(preg_replace('/[^\pL\pN]+/u', ' ', Str::ascii($title)) ?? ''));
        $key = trim(preg_replace('/\s+/u', ' ', $key) ?? '');

        return self::CANONICAL[$key] ?? $title;
    }
}
