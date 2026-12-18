PRAGMA foreign_keys = ON;

CREATE TABLE bungalow (
    id        INTEGER PRIMARY KEY,
    nom       TEXT    NOT NULL,
    capacite  INTEGER NOT NULL CHECK (capacite > 0),
    prix_base INTEGER NOT NULL CHECK (prix_base > 0)   -- en ariary, par nuit
);

-- Période de fermeture : nuits de `debut` (inclus) à `fin` (exclu).
-- `fin` est donc le premier jour où une arrivée redevient possible.
CREATE TABLE fermeture (
    id          INTEGER PRIMARY KEY,
    id_bungalow INTEGER NOT NULL REFERENCES bungalow(id),
    debut       TEXT NOT NULL,
    fin         TEXT NOT NULL,
    motif       TEXT,
    CHECK (fin > debut)
);

CREATE TABLE reservation (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    id_bungalow   INTEGER NOT NULL REFERENCES bungalow(id),
    nom_client    TEXT    NOT NULL,
    email         TEXT    NOT NULL,
    arrivee       TEXT    NOT NULL,
    depart        TEXT    NOT NULL,
    adultes       INTEGER NOT NULL CHECK (adultes >= 1),
    enfants       INTEGER NOT NULL DEFAULT 0 CHECK (enfants >= 0),
    statut        TEXT    NOT NULL DEFAULT 'CONFIRMEE' CHECK (statut IN ('CONFIRMEE','ANNULEE')),
    net           INTEGER NOT NULL,          -- nuits après remise (hors taxe)
    taxe          INTEGER NOT NULL,          -- taxe de séjour, payée sur place
    verse         INTEGER NOT NULL,          -- somme déjà versée en ligne
    penalite      INTEGER,                   -- renseignée à l'annulation
    remboursement INTEGER,                   -- renseigné à l'annulation
    cree_le       TEXT    NOT NULL,
    annulee_le    TEXT,
    CHECK (depart > arrivee)
);
CREATE INDEX idx_reservation_bungalow ON reservation(id_bungalow, arrivee, depart);

CREATE TABLE saison(
    id          INTEGER PRIMARY KEY,
    moisDebut   INTEGER NOT NULL CHECK (moisDebut BETWEEN 1 AND 12),
    moisFin     INTEGER NOT NULL CHECK (moisFin BETWEEN 1 AND 12),
    jourDebut   INTEGER NOT NULL CHECK (jourDebut BETWEEN 1 AND 31),
    jourFin     INTEGER NOT NULL CHECK (jourFin BETWEEN 1 AND 31),
    pourcentage INTEGER NOT NULL CHECK (pourcentage IN (100, 120, 150))
);

-- Remises (R8, R9).
CREATE TABLE typeRemise (
    id                     INTEGER PRIMARY KEY,
    code                   TEXT NOT NULL UNIQUE,
    libelle                TEXT NOT NULL,
    -- Coefficient de saison (table saison) qui rend la remise non applicable ; NULL = toujours applicable.
    coefficientSaisonExclu INTEGER
);

-- Palier : à partir de `seuil` (nuits pour la longue durée, séjours terminés pour la fidélité), `pourcentage` de remise.
CREATE TABLE remise (
    id           INTEGER PRIMARY KEY,
    idTypeRemise INTEGER NOT NULL REFERENCES typeRemise(id),
    seuil        INTEGER NOT NULL CHECK (seuil > 0),
    pourcentage  INTEGER NOT NULL CHECK (pourcentage BETWEEN 0 AND 100),
    UNIQUE (idTypeRemise, seuil)
);

-- Taxe de séjour (R11) : montant par adulte et par nuit, comptée sur les `nuitsMaximum` premières nuits.
CREATE TABLE taxeSejour (
    id                   INTEGER PRIMARY KEY,
    montantParAdulteNuit INTEGER NOT NULL CHECK (montantParAdulteNuit >= 0),
    nuitsMaximum         INTEGER NOT NULL CHECK (nuitsMaximum > 0)
);

-- Acompte (R12) : `pourcentage` du net, arrondi au multiple supérieur de `arrondi`, sans dépasser le net.
-- Net entier exigé si l'arrivée est dans moins de `joursAvantArrivee` jours.
CREATE TABLE acompte (
    id                INTEGER PRIMARY KEY,
    pourcentage       INTEGER NOT NULL CHECK (pourcentage BETWEEN 0 AND 100),
    arrondi           INTEGER NOT NULL CHECK (arrondi > 0),
    joursAvantArrivee INTEGER NOT NULL CHECK (joursAvantArrivee >= 0)
);
