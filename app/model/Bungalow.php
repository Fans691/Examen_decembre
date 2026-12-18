<?php
declare(strict_types=1);

namespace Bungalows\Model;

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
}