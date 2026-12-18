<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Disponibilite;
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

        // R2 : disponibilité (réservations CONFIRMEE et fermetures, au moins une nuit en commun).
        $db = Base::ouvrir();
        $idBungalow = (int) $donnees->id_bungalow;

        $requete = $db->prepare('SELECT nom FROM bungalow WHERE id = ?');
        $requete->execute([$idBungalow]);
        $nomBungalow = $requete->fetchColumn();
        if($nomBungalow === false) {
            \page([
                'message' => ['type' => 'erreur', 'texte' => 'Bungalow inconnu.'],
                'saisie' => $donnees->getData(),
            ]);
            return;
        }

        $disponibilite = new Disponibilite($db);
        if(!$disponibilite->estLibre($idBungalow, $dateArrivee->format('Y-m-d'), $dateDepart->format('Y-m-d'))) {
            \page([
                'message' => ['type' => 'erreur', 'texte' => "Bungalow $nomBungalow indisponible : au moins une nuit du séjour est déjà réservée ou le bungalow est fermé."],
                'saisie' => $donnees->getData(),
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
