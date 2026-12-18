<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Connexion SQLite fournie aux étudiants. */
final class Base
{
    private const RACINE = __DIR__ . '/..';

    /** Base de l'application (fichier data/bungalows.sqlite), créée avec les données de démonstration au premier appel. */
    public static function ouvrir(): PDO
    {
        $chemin = self::RACINE . '/data/bungalows.sqlite';
        $db = self::connexion('sqlite:' . $chemin);
        $schemaPresent = (int) $db->query(
            "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'bungalow'"
        )->fetchColumn() > 0;
        if (!$schemaPresent) {
            $db->exec(file_get_contents(self::RACINE . '/migrations/schema.sql'));
        }
        $donneesPresentes = (int) $db->query('SELECT COUNT(*) FROM bungalow')->fetchColumn() > 0;
        if (!$donneesPresentes) {
            $db->exec(file_get_contents(self::RACINE . '/migrations/seed.sql'));
        }
        $db->exec(file_get_contents(self::RACINE . '/migrations/saison.sql'));
        return $db;
    }

    /** Base vide en mémoire, avec le schéma seulement : sert aux tests. */
    public static function enMemoire(): PDO
    {
        $db = self::connexion('sqlite::memory:');
        $db->exec(file_get_contents(self::RACINE . '/migrations/schema.sql'));
        $db->exec(file_get_contents(self::RACINE . '/migrations/saison.sql'));
        return $db;
    }

    private static function connexion(string $dsn): PDO
    {
        $db = new PDO($dsn);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON');
        return $db;
    }
}
