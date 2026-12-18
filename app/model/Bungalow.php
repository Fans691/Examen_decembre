<?php
declare(strict_types=1);

namespace Bungalows\Model;

use Bungalows\Dates;
use PDO;

final class Bungalow
{
	public function __construct(private PDO $db)
	{
	}

	public function tous(): array
	{
		return $this->db
			->query('SELECT id, nom, capacite, prix_base FROM bungalow ORDER BY id')
			->fetchAll();
	}

	public function getById(int $id): ?array
	{
		$requete = $this->db->prepare(
			'SELECT id, nom, capacite, prix_base FROM bungalow WHERE id = :id'
		);
		$requete->execute(['id' => $id]);
		$bungalow = $requete->fetch();

		return $bungalow === false ? null : $bungalow;
	}



	public function estLibre(int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): bool
	{
		return $this->reservationsEnConflit($idBungalow, $arrivee, $depart, $ignorer) === 0
			&& $this->fermeturesEnConflit($idBungalow, $arrivee, $depart) === 0;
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

		$requete = $this->db->prepare($sql);
		$requete->execute($parametres);
		return (int) $requete->fetchColumn();
	}

	public function fermeturesEnConflit(int $idBungalow, string $arrivee, string $depart): int
	{
		$sql = "SELECT COUNT(*)
				FROM fermeture
				WHERE id_bungalow = :bungalow
				  AND debut < :depart
				  AND fin > :arrivee";

		$requete = $this->db->prepare($sql);
		$requete->execute([
			'bungalow' => $idBungalow,
			'arrivee' => $arrivee,
			'depart' => $depart,
		]);
		return (int) $requete->fetchColumn();
	}

    public function pourcentagePour(string $dat): ?int
    {
        $dateLue = Dates::lire($dat);
        if ($dateLue === null) {
            return null;
        }

        $jourDate = (int) $dateLue->format('md');
        $saisons = $this->db->query(
            'SELECT moisDebut, jourDebut, moisFin, jourFin, pourcentage FROM saison'
        )->fetchAll();

        foreach ($saisons as $saison) {
            $debut = (int) $saison['moisDebut'] * 100 + (int) $saison['jourDebut'];
            $fin = (int) $saison['moisFin'] * 100 + (int) $saison['jourFin'];
            $dansPeriode = $debut <= $fin
                ? $jourDate >= $debut && $jourDate <= $fin
                : $jourDate >= $debut || $jourDate <= $fin;

            if ($dansPeriode) {
                return (int) $saison['pourcentage'];
            }
        }

        return null;
    }
    
    public function sejourMinimal(string $arrivee, string $depart): int
    {
        $nuits = Dates::nuits($arrivee, $depart);

        $contientFetes = false;
        $contientHauteSaison = false;

        foreach ($nuits as $nuit) {
            $moisJour = (int) Dates::lire($nuit)->format('md');

            // 24 décembre au 31 décembre, ou 1er janvier 
            if ($moisJour >= 1224 || $moisJour <= 101) {
                $contientFetes = true;
            }

            // Haute saison = pourcentage de 150 
            $pourcentage = $this->pourcentagePour($nuit);
            if ($pourcentage === 150) {
                $contientHauteSaison = true;
            }
        }

        if ($contientFetes) {
            return 5;
        }

        if ($contientHauteSaison) {
            return 3;
        }

        return 1;
    }

    public function getPrixSaison(string $dateDebut, string $dateFin, int $prixBase): ?int
    {
        $total = 0;
        for($date = $dateDebut; $date < $dateFin; $date = Dates::ajouter($date, 1)) {
            $saison = $this->pourcentagePour($date);
            if($saison === null) {
                return null;
            }
            $jour = Dates::lire($date);
            $jourSemaine = (int) $jour->format('N');
            $estWeekend = $jourSemaine === 5 || $jourSemaine === 6;
            $weekend = $estWeekend ? 120 : 100;
            $prixNuit = $prixBase * $saison * $weekend / 10000;
            $total += (int) round($prixNuit);
        }
        return $total;
    }
}