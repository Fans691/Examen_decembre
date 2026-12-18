<?php
declare(strict_types=1);

namespace Bungalows\Model;

use PDO;

/** Lecture des remises stockées en base (tables typeRemise et remise). */
final class TypeRemise
{
	public const LONGUE_DUREE = 'LONGUE_DUREE';
	public const FIDELITE = 'FIDELITE';

	public function __construct(private PDO $db)
	{
	}


	public function paliers(string $code): array
	{
		$requete = $this->db->prepare(
			'SELECT r.seuil, r.pourcentage
			 FROM remise r
			 JOIN typeRemise t ON t.id = r.idTypeRemise
			 WHERE t.code = :code'
		);
		$requete->execute(['code' => $code]);

		$paliers = [];
		foreach ($requete->fetchAll() as $ligne) {
			$paliers[(int) $ligne['seuil']] = (int) $ligne['pourcentage'];
		}

		return $paliers;
	}

	/** Coefficient de saison qui rend ce type de remise non applicable, ou null s'il n'y en a pas. */
	public function coefficientSaisonExclu(string $code): ?int
	{
		$requete = $this->db->prepare('SELECT coefficientSaisonExclu FROM typeRemise WHERE code = :code');
		$requete->execute(['code' => $code]);
		$coefficient = $requete->fetchColumn();

		return $coefficient === false || $coefficient === null ? null : (int) $coefficient;
	}
}
