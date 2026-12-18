<?php
declare(strict_types=1);

use Bungalows\Base;
use Bungalows\Dates;
use Flight;

final class ReservationController
{
    public function devis(): void
    {
        $donnees = Flight::request()->data;
        $dates = new Dates();

        $dateArrivee = $dates->lire((string) $donnees->arrivee);
        $dateDepart = $dates->lire((string) $donnees->depart);
        if($dateArrivee === null || $dateDepart === null) {
            Flight::render('accueil', [
                'message' => ['type' => 'erreur', 'texte' => 'Dates invalides.'],
                'saisie' => (array) $donnees,
            ]);
            return;
        }

        $ecart = $dates->ecartJours($dateArrivee->format('Y-m-d'), $dateDepart->format('Y-m-d'));
        if($ecart <= 0) {
            Flight::render('accueil', [
                'message' => ['type' => 'erreur', 'texte' => 'La date de départ doit être après la date d\'arrivée.'],
                'saisie' => (array) $donnees,
            ]);
            return;
        }

        Flight::render('saisie', [
            'message' => ['type' => 'ok', 'texte' => "Devis calculé pour $ecart nuits."],
            'saisie' => (array) $donnees,
        ]);


    }

    public function annuler(string $id): void
    {
        $idReservation = (int) $id;
        // Appeler la logique d'annulation avec l'identifiant reçu.
    }
}