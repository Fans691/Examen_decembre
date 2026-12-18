<?php
declare(strict_types=1);

namespace Bungalows;

use Flight;
use Bungalows\Model\Bungalow;

final class ReservationController
{
    private Bungalow $bungalowModel;

    public function devis(): void
    {
        $this->bungalowModel = new Bungalow(Base::ouvrir());
        $donnees = Flight::request()->data;

        $dateArrivee = Dates::lire((string) $donnees->arrivee);
        $dateDepart = Dates::lire((string) $donnees->depart);
        if($dateArrivee === null || $dateDepart === null) {
            \page([
                'message' => ['type' => 'erreur', 'texte' => 'Dates invalides.'],
                'saisie' => (array) $donnees,
            ]);
            return;
        }

        $ecart = Dates::ecartJours($dateArrivee->format('Y-m-d'), $dateDepart->format('Y-m-d'));
        if($ecart<= 0) {
            \page([
                'message' => ['type' => 'erreur', 'texte' => 'La date de départ doit être après la date d\'arrivée.'],
                'saisie' => (array) $donnees,
            ]);
            return;
        }

        $ecart -=1;

        $nbrAdultes = (int) $donnees->adultes;
        $nbrEnfants = (int) $donnees->enfants;
        if($nbrAdultes < 1) {
            \page([
                'message' => ['type' => 'erreur', 'texte' => 'Il doit y avoir au moins un adulte.'],
                'saisie' => (array) $donnees,
            ]);
            return;
        }

        $idBungalow = (int) $donnees->id_bungalow;
        $bungalow = $this->bungalowModel->getById($idBungalow);

        if($bungalow === null) {
            \page([
                'message' => ['type' => 'erreur', 'texte' => 'Bungalow inconnu.'],
                'saisie' => (array) $donnees,
            ]);
            return;
        }

        $nbrplaceOccupe = $nbrAdultes + ($nbrEnfants/2);
        $nbrplaceLibre = $bungalow['capacite'];

        if($nbrplaceLibre < $nbrplaceOccupe) {
            \page([
                'message' => ['type' => 'erreur', 'texte' => "Capacite insuffisant pour ce bungalow (capacite maximale : $nbrplaceLibre)"],
                'saisie' => (array) $donnees,
            ]);
            return;
        }

        $arriveeStr = $dateArrivee->format('Y-m-d');
        $departStr = $dateDepart->format('Y-m-d');
        if(!$this->bungalowModel->estLibre($idBungalow, $arriveeStr, $departStr)) {
            $nomBungalow = $bungalow['nom'];
            \page([
                'message' => ['type' => 'erreur', 'texte' => "Bungalow $nomBungalow indisponible : au moins une nuit du séjour est déjà réservée ou le bungalow est fermé."],
                'saisie' => (array) $donnees,
            ]);
            return;
        }

        $nbrNuits = Dates::ecartJours($arriveeStr, $departStr);
        $nuitsMinimum = $this->bungalowModel->sejourMinimal($arriveeStr, $departStr);
        if ($nbrNuits < $nuitsMinimum) {
            \page([
                'message' => ['type' => 'erreur', 'texte' => "Séjour trop court : $nuitsMinimum nuits minimum requises pour ces dates (vous avez demandé $nbrNuits nuits)."],
                'saisie' => (array) $donnees,
            ]);
            return;
        }

        $prix = $this->bungalowModel->getPrixSaison($arriveeStr, $departStr, (int) $bungalow['prix_base']);

        \page([
            'message' => ['type' => 'ok', 'texte' => "Devis calculé pour $ecart nuits 
            \n prix unitaire : {$bungalow['prix_base']} Ar
            \n prix total : $prix Ar"],
            'saisie' => (array) $donnees,
        ]);


    }

    public function annuler(string $id): void
    {
        $idReservation = (int) $id;
        // Appeler la logique d'annulation avec l'identifiant reçu.
    }
}