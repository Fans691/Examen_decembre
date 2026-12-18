<?php
declare(strict_types=1);

namespace Bungalows\Model;

use PDO;

final class Reservation
{
	public function __construct(private PDO $db)
	{
	}

	/**
	 * R9 : nombre de séjours terminés d'un client à la date du jour.
	 * Séjour terminé = réservation CONFIRMEE dont le départ est le jour même ou avant.
	 * Le courriel identifie le client : majuscules et espaces autour ignorés.
	 */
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
}
