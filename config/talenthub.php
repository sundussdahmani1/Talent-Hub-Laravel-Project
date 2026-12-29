<?php

return [
    'search' => [
        'meilisearch' => [
            'enabled' => env('MEILISEARCH_ENABLED', false),
            'host' => env('MEILISEARCH_HOST', 'http://meilisearch:7700'),
            'key' => env('MEILISEARCH_KEY'),
            'index_prefix' => env('MEILISEARCH_INDEX_PREFIX', 'talenthub_company_'),
        ],
    ],
    'model_version' => 'match-1.0',

    'locales' => ['fr' => 'Français', 'en' => 'English', 'ar' => 'العربية'],

    // Plans d'abonnement. null = illimité. Prix en MAD par mois.
    'plans' => [
        'starter' => ['label' => 'Démarrage', 'offers' => 3, 'users' => 3, 'applications' => 100, 'price' => 0],
        'pro' => ['label' => 'Équipe', 'offers' => 25, 'users' => 15, 'applications' => 2000, 'price' => 990],
        'business' => ['label' => 'Entreprise', 'offers' => null, 'users' => null, 'applications' => null, 'price' => 3900],
    ],

    'default_stages' => [
        ['name' => 'Tri', 'kind' => 'screen'],
        ['name' => 'Entretien téléphonique', 'kind' => 'phone'],
        ['name' => 'Test', 'kind' => 'test'],
        ['name' => 'Entretiens', 'kind' => 'interview'],
        ['name' => 'Offre', 'kind' => 'offer'],
        ['name' => 'Embauche', 'kind' => 'hired'],
    ],

    'rejection_reasons' => [
        'profil' => 'Profil ne correspondant pas au poste',
        'experience' => 'Expérience insuffisante',
        'competences' => 'Compétences manquantes',
        'salaire' => 'Prétentions salariales trop élevées',
        'localisation' => 'Localisation incompatible',
        'autre_candidat' => 'Un autre candidat a été retenu',
        'retrait' => 'Poste annulé ou gelé',
        'eliminatoire' => 'Critère éliminatoire non satisfait',
    ],

    // Poids des composantes du score (somme = 100). Aucun critère sensible n'y figure.
    'weights' => ['skills' => 60, 'experience' => 20, 'location' => 10, 'salary' => 10],

    'sources' => [
        'site_carriere' => 'Site carrière',
        'rekrute' => 'ReKrute',
        'emploi_ma' => 'Emploi.ma',
        'linkedin' => 'LinkedIn',
        'cooptation' => 'Cooptation',
        'autre' => 'Autre',
    ],

    'contract_types' => ['CDI', 'CDD', 'Stage', 'Freelance', 'Alternance'],

    'upload' => ['max_kb' => 5120, 'extensions' => ['pdf', 'docx', 'txt', 'png', 'jpg', 'jpeg']],

    // Chemin du binaire clamscan, ex. /usr/bin/clamscan. Vide = analyse désactivée.
    'clamscan' => env('TALENTHUB_CLAMSCAN'),

    // OCR des CV au format image (chemin de tesseract, ex. /usr/bin/tesseract). Vide = désactivé.
    'tesseract' => env('TALENTHUB_TESSERACT'),
    'tesseract_langs' => env('TALENTHUB_TESSERACT_LANGS', 'fra+eng'),

    // Disque de stockage des fichiers chiffrés : local, ou s3 (compatible MinIO) en production.
    'disk' => env('TALENTHUB_DISK', 'local'),

    // Candidature sans réponse humaine au-delà de ce nombre de jours : signalée au tableau de bord.
    'response_sla_days' => 5,

    // Candidatures par minute et par adresse IP. Relever en recette pour un test de charge.
    'apply_per_minute' => env('TALENTHUB_APPLY_PER_MINUTE', 10),

    'cities' => ['Casablanca', 'Rabat', 'Marrakech', 'Safi', 'Tanger', 'Fès', 'Agadir', 'Meknès', 'Oujda', 'Kénitra', 'Tétouan', 'El Jadida', 'Essaouira', 'Laâyoune'],
];
