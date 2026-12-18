<?php
declare(strict_types=1);

namespace Bungalows;

final class Remise
{

    private array $paliersLongueDuree;

    /** @param array<int, int> $paliersLongueDuree nombre de nuits minimum => pourcentage */
    public function __construct(array $paliersLongueDuree)
    {
        // Tri du plus grand seuil au plus petit : le premier seuil atteint est le meilleur.
        krsort($paliersLongueDuree);
        $this->paliersLongueDuree = $paliersLongueDuree;
    }

    /** R8 : pourcentage de la remise de longue durée selon le nombre de nuits (0 si aucun palier atteint). */
    public function pourcentageLongueDuree(int $nombreNuits): int
    {
        foreach ($this->paliersLongueDuree as $seuil => $pourcentage) {
            if ($nombreNuits >= $seuil) {
                return $pourcentage;
            }
        }

        return 0;
    }


    public function montant(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }
}
