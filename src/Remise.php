<?php
declare(strict_types=1);

namespace Bungalows;

final class Remise
{
    private array $paliersLongueDuree;
    private array $paliersFidelite;

    /**
     * @param array<int, int> $paliersLongueDuree nombre de nuits minimum => pourcentage
     * @param array<int, int> $paliersFidelite    nombre de séjours terminés minimum => pourcentage
     */
    public function __construct(array $paliersLongueDuree, array $paliersFidelite)
    {
        // Tri du plus grand seuil au plus petit : le premier seuil atteint est le meilleur.
        krsort($paliersLongueDuree);
        krsort($paliersFidelite);
        $this->paliersLongueDuree = $paliersLongueDuree;
        $this->paliersFidelite = $paliersFidelite;
    }

    /** R8 : pourcentage de la remise de longue durée selon le nombre de nuits (0 si aucun palier atteint). */
    public function pourcentageLongueDuree(int $nombreNuits): int
    {
        return $this->pourcentageSelonPaliers($this->paliersLongueDuree, $nombreNuits);
    }

    /** R9 : pourcentage de fidélité selon les séjours terminés ; 0 si une nuit est en haute saison. */
    public function pourcentageFidelite(int $sejoursTermines, bool $hauteSaison): int
    {
        if ($hauteSaison) {
            return 0;
        }

        return $this->pourcentageSelonPaliers($this->paliersFidelite, $sejoursTermines);
    }

    /**
     * R10 : les remises ne se cumulent pas, on garde la plus forte.
     * En cas d'égalité, la remise de longue durée est retenue.
     *
     * @return array{type: string, pourcentage: int} type : 'longue durée', 'fidélité' ou 'aucune'
     */
    public function retenue(int $pourcentageLongueDuree, int $pourcentageFidelite): array
    {
        if ($pourcentageLongueDuree === 0 && $pourcentageFidelite === 0) {
            return ['type' => 'aucune', 'pourcentage' => 0];
        }

        if ($pourcentageLongueDuree >= $pourcentageFidelite) {
            return ['type' => 'longue durée', 'pourcentage' => $pourcentageLongueDuree];
        }

        return ['type' => 'fidélité', 'pourcentage' => $pourcentageFidelite];
    }

    /** Remise en ariary : sous_total × pourcentage / 100, arrondie à l'ariary le plus proche (0,5 vers le haut). */
    public function montant(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }

    /** Pourcentage du plus grand seuil atteint par la valeur (paliers triés du plus grand au plus petit). */
    private function pourcentageSelonPaliers(array $paliers, int $valeur): int
    {
        foreach ($paliers as $seuil => $pourcentage) {
            if ($valeur >= $seuil) {
                return $pourcentage;
            }
        }

        return 0;
    }
}
