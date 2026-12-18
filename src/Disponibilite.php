<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public function __construct(private PDO $db)
    {
    }
    public function estLibre(int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): bool
    {
        return $this->conflits($idBungalow, $arrivee, $depart, $ignorer) === 0;
    }

    public function conflits(int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): int
    {
        return $this->reservationsEnConflit($idBungalow, $arrivee, $depart, $ignorer)
            + $this->fermeturesEnConflit($idBungalow, $arrivee, $depart);
    }


    public function reservationsEnConflit(int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): int
    {
        $sql = "SELECT COUNT(*)
                FROM reservation
                WHERE id_bungalow = :bungalow
                  AND statut = 'CONFIRMEE'
                  AND arrivee < :depart
                  AND depart > :arrivee";

        $parametres = [
            'bungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ];

        if ($ignorer !== null) {
            $sql .= ' AND id <> :ignorer';
            $parametres['ignorer'] = $ignorer;
        }

        return $this->compter($sql, $parametres);
    }

    public function fermeturesEnConflit(int $idBungalow, string $arrivee, string $depart): int
    {
        $sql = "SELECT COUNT(*)
                FROM fermeture
                WHERE id_bungalow = :bungalow
                  AND debut < :depart
                  AND fin > :arrivee";

        return $this->compter($sql, [
            'bungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ]);
    }


    private function compter(string $sql, array $parametres): int
    {
        $requete = $this->db->prepare($sql);
        $requete->execute($parametres);

        return (int) $requete->fetchColumn();
    }
}
