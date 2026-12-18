<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Base;
use Bungalows\Dates;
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

        $prixNuit = (int) $bungalow['prix_base'];
        $detail = [];
        $sousTotal = 0;
        foreach (Dates::nuits($arriveeStr, $departStr) as $nuit) {
            $detail[] = [$nuit, $prixNuit];
            $sousTotal += $prixNuit;
        }

        $configRemises = require __DIR__ . '/../config/remises.php';
        $remise = new Remise($configRemises['longue_duree']);
        $pourcentage = $remise->pourcentageLongueDuree($ecart);
        $montantRemise = $remise->montant($sousTotal, $pourcentage);
        $net = $sousTotal - $montantRemise;

        \page([
            'message' => ['type' => 'ok', 'texte' => "Devis calculé pour $ecart nuits."],
            'saisie' => $donnees->getData(),
            'resultat' => [
                'erreurs' => [],
                'lignes' => [
                    ['Nombre de nuits', (string) $ecart],
                    ['Sous-total', $sousTotal],
                    [$pourcentage > 0 ? "Remise longue durée ($pourcentage %)" : 'Remise', $pourcentage > 0 ? $montantRemise : 'aucune'],
                    ['Net', $net],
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
