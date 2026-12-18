<?php
declare(strict_types=1);

namespace Bungalows\Model;

use Bungalows\Dates;
use PDO;

final class Reservation
{
	public function __construct(private PDO $db)
	{
	}

	public function sejoursTermines(string $email, string $jour): int
	{
		$requete = $this->db->prepare(
			"SELECT COUNT(*)
			 FROM reservation
			 WHERE LOWER(TRIM(email)) = :email
			   AND statut = 'CONFIRMEE'
			   AND depart <= :jour"
		);
		$requete->execute([
			'email' => strtolower(trim($email)),
			'jour' => $jour,
		]);

		return (int) $requete->fetchColumn();
	}


	public function enregistrer(Bungalow $bungalowModel, array $reservation): ?int
	{
		$this->db->exec('BEGIN IMMEDIATE');

		try {
			if (!$bungalowModel->estLibre($reservation['id_bungalow'], $reservation['arrivee'], $reservation['depart'])) {
				$this->db->exec('ROLLBACK');
				return null;
			}

			$requete = $this->db->prepare(
				'INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le)
				 VALUES (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants, :net, :taxe, :verse, :cree_le)'
			);
			$requete->execute($reservation);
			$id = (int) $this->db->lastInsertId();

			$this->db->exec('COMMIT');
			return $id;
		} catch (\Throwable $erreur) {
			$this->db->exec('ROLLBACK');
			throw $erreur;
		}
	}

	public function remiseLongueDuree(int $nombreNuits): int
	{
		return $this->pourcentageRemise('LONGUE_DUREE', $nombreNuits);
	}

	public function remiseFidelite(int $sejoursTermines, bool $hauteSaison): int
	{
		if ($hauteSaison) {
			return 0;
		}

		return $this->pourcentageRemise('FIDELITE', $sejoursTermines);
	}

	public function coefficientSaisonSansFidelite(): ?int
	{
		$requete = $this->db->prepare("SELECT coefficientSaisonExclu FROM typeRemise WHERE code = 'FIDELITE'");
		$requete->execute();
		$coefficient = $requete->fetchColumn();

		if ($coefficient === false || $coefficient === null) {
			return null;
		}

		return (int) $coefficient;
	}

	public function remiseRetenue(int $longueDuree, int $fidelite): array
	{
		if ($longueDuree === 0 && $fidelite === 0) {
			return ['type' => 'aucune', 'pourcentage' => 0];
		}

		if ($longueDuree >= $fidelite) {
			return ['type' => 'longue durée', 'pourcentage' => $longueDuree];
		}

		return ['type' => 'fidélité', 'pourcentage' => $fidelite];
	}

	public function montantRemise(int $sousTotal, int $pourcentage): int
	{
		return intdiv($sousTotal * $pourcentage + 50, 100);
	}

	public function taxeSejour(int $adultes, int $nombreNuits): int
	{
		$requete = $this->db->prepare('SELECT montantParAdulteNuit, nuitsMaximum FROM taxeSejour WHERE id = 1');
		$requete->execute();
		$taxe = $requete->fetch();

		$nuitsComptees = min($nombreNuits, (int) $taxe['nuitsMaximum']);

		return $adultes * $nuitsComptees * (int) $taxe['montantParAdulteNuit'];
	}

	public function acompte(int $net, string $arrivee, string $jour): int
	{
		$requete = $this->db->prepare('SELECT pourcentage, arrondi, joursAvantArrivee FROM acompte WHERE id = 1');
		$requete->execute();
		$acompte = $requete->fetch();

		if (Dates::ecartJours($jour, $arrivee) < (int) $acompte['joursAvantArrivee']) {
			return $net;
		}

		$pourcentage = (int) $acompte['pourcentage'];
		$arrondi = (int) $acompte['arrondi'];
		$diviseur = 100 * $arrondi;
		$montant = intdiv($net * $pourcentage + $diviseur - 1, $diviseur) * $arrondi;

		return min($montant, $net);
	}

	public function getById(int $id): ?array
	{
		$requete = $this->db->prepare('SELECT * FROM reservation WHERE id = :id');
		$requete->execute(['id' => $id]);
		$reservation = $requete->fetch();

		return $reservation === false ? null : $reservation;
	}

	public function penaliteAnnulation(int $net, string $arrivee, string $dateAnnulation, bool $arriveeHauteSaison): array
	{
		$joursAvant = Dates::ecartJours($dateAnnulation, $arrivee);

		$pourcentage = $this->pourcentagePenalite($joursAvant, $arriveeHauteSaison);

		$penalite = intdiv($net * $pourcentage + 50, 100);

		return [
			'pourcentage' => $pourcentage,
			'penalite' => $penalite,
		];
	}

	public function pourcentagePenalite(int $joursAvant, bool $hauteSaison): int
	{
		if ($hauteSaison) {
			if ($joursAvant >= 28) {
				return 0;
			}
			if ($joursAvant >= 14) {
				return 30;
			}
			if ($joursAvant >= 4) {
				return 70;
			}
			return 100;
		}

		if ($joursAvant >= 14) {
			return 0;
		}
		if ($joursAvant >= 7) {
			return 30;
		}
		if ($joursAvant >= 2) {
			return 70;
		}
		return 100;
	}

	public function annuler(int $id, int $penalite, int $remboursement, string $dateAnnulation): void
	{
		$requete = $this->db->prepare(
			"UPDATE reservation
			 SET statut = 'ANNULEE',
			     penalite = :penalite,
			     remboursement = :remboursement,
			     annulee_le = :dateAnnulation
			 WHERE id = :id"
		);
		$requete->execute([
			'id' => $id,
			'penalite' => $penalite,
			'remboursement' => $remboursement,
			'dateAnnulation' => $dateAnnulation,
		]);
	}

	private function pourcentageRemise(string $code, int $valeur): int
	{
		$requete = $this->db->prepare(
			'SELECT r.pourcentage
			 FROM remise r
			 JOIN typeRemise t ON t.id = r.idTypeRemise
			 WHERE t.code = :code
			   AND r.seuil <= :valeur
			 ORDER BY r.seuil DESC
			 LIMIT 1'
		);
		$requete->execute(['code' => $code, 'valeur' => $valeur]);
		$pourcentage = $requete->fetchColumn();

		if ($pourcentage === false) {
			return 0;
		}

		return (int) $pourcentage;
	}
}
