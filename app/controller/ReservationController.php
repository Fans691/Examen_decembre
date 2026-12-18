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
    private Reservation $reservationModel;

    public function devis(): void
    {
        $donnees = Flight::request()->data;
        $devis = $this->calculer();

        if (isset($devis['erreur'])) {
            \page([
                'message' => ['type' => 'erreur', 'texte' => $devis['erreur']],
                'saisie' => $donnees->getData(),
            ]);
            return;
        }

        \page([
            'message' => ['type' => 'ok', 'texte' => "Devis calculé pour {$devis['nuits']} nuits. Prix saisonnier total : {$devis['sousTotal']} Ar."],
            'saisie' => $donnees->getData(),
            'resultat' => [
                'erreurs' => [],
                'lignes' => $devis['lignes'],
                'detail' => [],
                'reservable' => true,
            ],
        ]);
    }

    public function reserver(): void
    {
        $donnees = Flight::request()->data;
        $devis = $this->calculer();

        if (isset($devis['erreur'])) {
            \page([
                'message' => ['type' => 'erreur', 'texte' => 'Réservation refusée : ' . $devis['erreur']],
                'saisie' => $donnees->getData(),
            ]);
            return;
        }

        // R15 : disponibilité vérifiée et réservation enregistrée dans la même transaction.
        $id = $this->reservationModel->enregistrer($this->bungalowModel, [
            'id_bungalow' => $devis['idBungalow'],
            'nom_client' => trim((string) $donnees->nom_client),
            'email' => trim((string) $donnees->email),
            'arrivee' => $devis['arrivee'],
            'depart' => $devis['depart'],
            'adultes' => $devis['adultes'],
            'enfants' => $devis['enfants'],
            'net' => $devis['net'],
            'taxe' => $devis['taxe'],
            'verse' => $devis['acompte'],
            'cree_le' => \jourDuFormulaire(),
        ]);

        if ($id === null) {
            \page([
                'message' => ['type' => 'erreur', 'texte' => "Réservation refusée : le bungalow {$devis['nomBungalow']} vient d'être réservé pour ces dates."],
                'saisie' => $donnees->getData(),
            ]);
            return;
        }

        \page([
            'message' => ['type' => 'ok', 'texte' => "Réservation n° $id enregistrée. Acompte versé : {$devis['acompte']} Ar."],
        ]);
    }

    public function annuler(string $id): void
    {
        $db = Base::ouvrir();
        $reservationModel = new Reservation($db);
        $bungalowModel = new Bungalow($db);
        $dateAnnulation = \jourDuFormulaire();

        // Chercher la réservation
        $idReservation = (int) $id;
        $reservation = $reservationModel->getById($idReservation);

        if ($reservation === null) {
            \page([
                'message' => ['type' => 'erreur', 'texte' => 'Réservation inconnue.'],
            ]);
            return;
        }

        if ($reservation['statut'] === 'ANNULEE') {
            \page([
                'message' => ['type' => 'erreur', 'texte' => 'Cette réservation est déjà annulée.'],
            ]);
            return;
        }

        // Séjour terminé : date d'annulation >= date de départ
        if ($dateAnnulation >= $reservation['depart']) {
            \page([
                'message' => ['type' => 'erreur', 'texte' => 'Annulation impossible : le séjour est terminé.'],
            ]);
            return;
        }

        // R14 : la nuit d'arrivée est-elle en haute saison ?
        $arriveeHauteSaison = $bungalowModel->pourcentagePour($reservation['arrivee']) === 150;

        // R13 : calcul de la pénalité
        $net = (int) $reservation['net'];
        $verse = (int) $reservation['verse'];

        $resultat = $reservationModel->penaliteAnnulation(
            $net,
            $reservation['arrivee'],
            $dateAnnulation,
            $arriveeHauteSaison
        );

        $penalite = $resultat['penalite'];
        $remboursement = max(0, $verse - $penalite);
        $resteDu = max(0, $penalite - $verse);

        // Enregistrer l'annulation
        $reservationModel->annuler($idReservation, $penalite, $remboursement, $dateAnnulation);

        $pourcentage = $resultat['pourcentage'];
        \page([
            'message' => [
                'type' => 'ok',
                'texte' => "Réservation n°$idReservation annulée."
                    . " Pénalité : $pourcentage % = $penalite Ar."
                    . " Remboursement : $remboursement Ar."
                    . ($resteDu > 0 ? " Reste dû : $resteDu Ar." : ''),
            ],
        ]);
    }

    private function calculer(): array
    {
        $db = Base::ouvrir();
        $this->bungalowModel = new Bungalow($db);
        $this->reservationModel = new Reservation($db);
        $donnees = Flight::request()->data;

        $dateArrivee = Dates::lire((string) $donnees->arrivee);
        $dateDepart = Dates::lire((string) $donnees->depart);
        if($dateArrivee === null || $dateDepart === null) {
            return ['erreur' => 'Dates invalides.'];
        }

        $ecart = Dates::ecartJours($dateArrivee->format('Y-m-d'), $dateDepart->format('Y-m-d'));
        if($ecart <= 0) {
            return ['erreur' => 'La date de départ doit être après la date d\'arrivée.'];
        }

        $nbrAdultes = (int) $donnees->adultes;
        $nbrEnfants = (int) $donnees->enfants;
        if($nbrAdultes < 1) {
            return ['erreur' => 'Il doit y avoir au moins un adulte.'];
        }

        $idBungalow = (int) $donnees->id_bungalow;
        $bungalow = $this->bungalowModel->getById($idBungalow);

        if($bungalow === null) {
            return ['erreur' => 'Bungalow inconnu.'];
        }

        $nbrplaceOccupe = $nbrAdultes + ($nbrEnfants/2);
        $nbrplaceLibre = $bungalow['capacite'];

        if($nbrplaceLibre < $nbrplaceOccupe) {
            return ['erreur' => "Capacite insuffisant pour ce bungalow (capacite maximale : $nbrplaceLibre)"];
        }

        $arriveeStr = $dateArrivee->format('Y-m-d');
        $departStr = $dateDepart->format('Y-m-d');
        if(!$this->bungalowModel->estLibre($idBungalow, $arriveeStr, $departStr)) {
            $nomBungalow = $bungalow['nom'];
            return ['erreur' => "Bungalow $nomBungalow indisponible : au moins une nuit du séjour est déjà réservée ou le bungalow est fermé."];
        }

        $nbrNuits = Dates::ecartJours($arriveeStr, $departStr);
        $nuitsMinimum = $this->bungalowModel->sejourMinimal($arriveeStr, $departStr);
        if ($nbrNuits < $nuitsMinimum) {
            return ['erreur' => "Séjour trop court : $nuitsMinimum nuits minimum requises pour ces dates (vous avez demandé $nbrNuits nuits)."];
        }

        $sousTotal = $this->bungalowModel->getPrixSaison($arriveeStr, $departStr, (int) $bungalow['prix_base']);

        // R8 : longue durée.
        $pourcentageLongueDuree = $this->reservationModel->remiseLongueDuree($ecart);

        // R9 : fidélité, sauf si une nuit est en haute saison.
        $sejoursTermines = $this->reservationModel->sejoursTermines((string) $donnees->email, \jourDuFormulaire());
        $coefficientSansFidelite = $this->reservationModel->coefficientSaisonSansFidelite();
        $hauteSaison = false;
        foreach (Dates::nuits($arriveeStr, $departStr) as $nuit) {
            if ($coefficientSansFidelite !== null && $this->bungalowModel->pourcentagePour($nuit) === $coefficientSansFidelite) {
                $hauteSaison = true;
            }
        }
        $pourcentageFidelite = $this->reservationModel->remiseFidelite($sejoursTermines, $hauteSaison);

        // R10 : la plus forte des deux, sans cumul.
        $retenue = $this->reservationModel->remiseRetenue($pourcentageLongueDuree, $pourcentageFidelite);
        $pourcentage = $retenue['pourcentage'];
        $montantRemise = $this->reservationModel->montantRemise($sousTotal, $pourcentage);
        $net = $sousTotal - $montantRemise;

        // R11 : taxe de séjour.
        $montantTaxe = $this->reservationModel->taxeSejour($nbrAdultes, $ecart);
        $total = $net + $montantTaxe;

        // R12 : acompte.
        $montantAcompte = $this->reservationModel->acompte($net, $arriveeStr, \jourDuFormulaire());

        return [
            'idBungalow' => $idBungalow,
            'nomBungalow' => $bungalow['nom'],
            'arrivee' => $arriveeStr,
            'depart' => $departStr,
            'adultes' => $nbrAdultes,
            'enfants' => $nbrEnfants,
            'nuits' => $ecart,
            'sousTotal' => $sousTotal,
            'net' => $net,
            'taxe' => $montantTaxe,
            'acompte' => $montantAcompte,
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
        ];
    }
}
