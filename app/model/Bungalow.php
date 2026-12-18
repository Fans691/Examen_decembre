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

}