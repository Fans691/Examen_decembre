DROP TABLE IF EXISTS saison;
DROP TABLE IF EXISTS typeSaison;

CREATE TABLE IF NOT EXISTS typeSaison (
    id          INTEGER PRIMARY KEY,
    libelle     TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS saison (
    id           INTEGER PRIMARY KEY,
    moisDebut    INTEGER NOT NULL CHECK (moisDebut BETWEEN 1 AND 12),
    moisFin      INTEGER NOT NULL CHECK (moisFin BETWEEN 1 AND 12),
    jourDebut    INTEGER NOT NULL CHECK (jourDebut BETWEEN 1 AND 31),
    jourFin      INTEGER NOT NULL CHECK (jourFin BETWEEN 1 AND 31),
    pourcentage  INTEGER NOT NULL CHECK (pourcentage IN (100, 120, 150)),
    idTypeSaison INTEGER NOT NULL REFERENCES typeSaison(id)
);

INSERT OR IGNORE INTO typeSaison (id, libelle) VALUES
    (1, 'Haute saison'),
    (2, 'Moyenne saison'),
    (3, 'Basse saison');

INSERT OR IGNORE INTO saison (id, moisDebut, jourDebut, moisFin, jourFin, pourcentage, idTypeSaison) VALUES
    (1, 7, 15, 9, 15, 150, 1),
    (2, 5, 1, 7, 14, 120, 2),
    (3, 9, 16, 11, 30, 120, 2),
    (4, 12, 15, 1, 5, 150, 1),
    (5, 1, 6, 4, 30, 100, 3),
    (6, 12, 1, 12, 14, 100, 3);
