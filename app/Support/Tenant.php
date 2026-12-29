<?php

namespace App\Support;

/**
 * Contexte d'entreprise courant. Toutes les requêtes sur les modèles
 * "locataires" passent par TenantScope, qui lit cette valeur.
 */
final class Tenant
{
    private static ?int $id = null;

    private static int $bypass = 0;

    public static function set(?int $id): void
    {
        self::$id = $id;
    }

    public static function id(): ?int
    {
        return self::$id;
    }

    public static function bypassing(): bool
    {
        return self::$bypass > 0;
    }

    /** Exécute $fn sans filtre de locataire (réservé aux tâches système et aux compteurs agrégés). */
    public static function bypass(callable $fn)
    {
        self::$bypass++;
        try {
            return $fn();
        } finally {
            self::$bypass--;
        }
    }

    /** Exécute $fn dans le contexte d'une autre entreprise, puis restaure le contexte précédent. */
    public static function within(?int $id, callable $fn)
    {
        $previous = self::$id;
        self::$id = $id;
        try {
            return $fn();
        } finally {
            self::$id = $previous;
        }
    }
}
