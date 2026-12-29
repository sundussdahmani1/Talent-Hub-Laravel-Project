<?php

use Carbon\CarbonInterface;

if (! function_exists('local_time')) {
    /** Affiche une date UTC dans le fuseau de l'entreprise courante. */
    function local_time(?CarbonInterface $date, string $format = 'd/m/Y H:i'): string
    {
        if (! $date) {
            return '';
        }
        $tz = app()->bound('company') ? app('company')->timezone : config('app.timezone');

        return $date->copy()->setTimezone($tz)->translatedFormat($format);
    }
}

if (! function_exists('plain_status')) {
    function plain_status(string $status): string
    {
        return [
            'draft' => 'Brouillon', 'pending_approval' => 'En attente de validation', 'published' => 'Publiée',
            'closed' => 'Clôturée', 'archived' => 'Archivée', 'active' => 'En cours', 'rejected' => 'Écartée',
            'hired' => 'Embauché', 'withdrawn' => 'Retirée', 'duplicate' => 'Doublon', 'proposed' => 'Créneaux proposés',
            'confirmed' => 'Confirmé', 'cancelled' => 'Annulé', 'approved' => 'Budget validé',
        ][$status] ?? $status;
    }
}

if (! function_exists('score_class')) {
    function score_class(?float $score): string
    {
        return $score === null ? '' : ($score >= 70 ? 'hi' : ($score >= 45 ? 'mid' : 'lo'));
    }
}

if (! function_exists('stage_kind_label')) {
    function stage_kind_label(string $kind): string
    {
        return [
            'screen' => 'Tri', 'phone' => 'Entretien téléphonique', 'test' => 'Test',
            'interview' => 'Entretiens', 'offer' => 'Offre', 'hired' => 'Embauche',
        ][$kind] ?? $kind;
    }
}

if (! function_exists('viewer_tz')) {
    /** Fuseau du visiteur (cookie posé par le navigateur), sinon celui de l'entreprise. */
    function viewer_tz(): string
    {
        $tz = request()->cookie('th_tz');
        if ($tz && in_array($tz, timezone_identifiers_list(), true)) {
            return $tz;
        }

        return app()->bound('company') ? app('company')->timezone : config('app.timezone');
    }
}

if (! function_exists('viewer_time')) {
    function viewer_time(?CarbonInterface $date, string $format = 'd/m/Y H:i'): string
    {
        return $date ? $date->copy()->setTimezone(viewer_tz())->translatedFormat($format) : '';
    }
}
