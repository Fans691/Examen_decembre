<?php
declare(strict_types=1);

namespace Bungalows;

use Flight;

final class ReservationController
{
    public function devis(): void
    {
        $donnees = Flight::request()->data;

        // puis afficher le résultat avec Flight::render().
    }

    public function annuler(string $id): void
    {
        $idReservation = (int) $id;
        // Appeler la logique d'annulation avec l'identifiant reçu.
    }
}