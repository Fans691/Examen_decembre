<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Base;
use Bungalows\Dates;
use Flight;
use Bungalows\Model\Bungalow;
use Bungalows\Model\Reservation;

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
        if($ecart <= 0) {
            \page([
                'message' => ['type' => 'erreur', 'texte' => 'La date de départ doit être après la date d\'arrivée.'],
                'saisie' => (array) $donnees,
            ]);
            return;
        }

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

        $sousTotal = $this->bungalowModel->getPrixSaison($arriveeStr, $departStr, (int) $bungalow['prix_base']);
        $detail = [];

        $reservationModel = new Reservation(Base::ouvrir());

        // R8 : longue durée.
        $pourcentageLongueDuree = $reservationModel->remiseLongueDuree($ecart);

        // R9 : fidélité, sauf si une nuit est en haute saison (saison du binôme).
        $sejoursTermines = $reservationModel->sejoursTermines((string) $donnees->email, \jourDuFormulaire());
        $coefficientSansFidelite = $reservationModel->coefficientSaisonSansFidelite();
        $hauteSaison = false;
        foreach (Dates::nuits($arriveeStr, $departStr) as $nuit) {
            if ($coefficientSansFidelite !== null && $this->bungalowModel->pourcentagePour($nuit) === $coefficientSansFidelite) {
                $hauteSaison = true;
            }
        }
        $pourcentageFidelite = $reservationModel->remiseFidelite($sejoursTermines, $hauteSaison);

        // R10 : la plus forte des deux, sans cumul.
        $retenue = $reservationModel->remiseRetenue($pourcentageLongueDuree, $pourcentageFidelite);
        $pourcentage = $retenue['pourcentage'];
        $montantRemise = $reservationModel->montantRemise($sousTotal, $pourcentage);
        $net = $sousTotal - $montantRemise;

        // R11 : taxe de séjour, jamais remisée, payée sur place.
        $montantTaxe = $reservationModel->taxeSejour($nbrAdultes, $ecart);
        $total = $net + $montantTaxe;

        // R12 : acompte payé en ligne, calculé sur le net (hors taxe).
        $montantAcompte = $reservationModel->acompte($net, $arriveeStr, \jourDuFormulaire());

        \page([
            'message' => ['type' => 'ok', 'texte' => "Devis calculé pour $ecart nuits. Prix saisonnier total : $sousTotal Ar."],
            'saisie' => $donnees->getData(),
            'resultat' => [
                'erreurs' => [],
                'lignes' => [
                    ['Nombre de nuits', (string) $ecart],
                    ['Sous-total', $sousTotal],
                    ['Séjours terminés du client', (string) $sejoursTermines],
                    $pourcentage > 0
                        ? ['Remise ' . $retenue['type'] . " ($pourcentage %)", $montantRemise]
                        : ['Remise', $hauteSaison && $sejoursTermines > 0 ? 'aucune (haute saison)' : 'aucune'],
                    ['Net', $net],
                    ['Taxe de séjour (payée sur place)', $montantTaxe],
                    ['Total', $total],
                    ['Acompte (payé en ligne)', $montantAcompte],
                ],
                'detail' => $detail,
                'reservable' => false,
            ],
        ]);


    }

    public function annuler(string $id): void
    {
        $idReservation = (int) $id;
        // Appeler la logique d'annulation avec l'identifiant reçu.
    }
}
