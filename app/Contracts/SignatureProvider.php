<?php

namespace App\Contracts;

use App\Models\Application;

/**
 * Point d'extension pour la signature électronique. L'implémentation de référence (InternalSignature)
 * enregistre un nom saisi, horodaté. Un connecteur vers un prestataire qualifié implémente la même interface.
 */
interface SignatureProvider
{
    public function sign(Application $application, string $signerName, string $ipHash): void;
}
