-- Schéma minimal de test : un blog (auteurs / articles / commentaires).
-- Chargé en mémoire par DatabaseTestCase avant chaque test pour garantir l'isolation.

CREATE TABLE auteurs (
    id    INTEGER PRIMARY KEY AUTOINCREMENT,
    nom   TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE
);

CREATE TABLE articles (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    auteur_id   INTEGER NOT NULL REFERENCES auteurs(id),
    titre       TEXT NOT NULL,
    slug        TEXT NOT NULL UNIQUE,
    corps       TEXT,
    publie      INTEGER NOT NULL DEFAULT 0,
    vues        INTEGER NOT NULL DEFAULT 0,
    publie_le   TEXT,
    supprime_le TEXT
);

CREATE TABLE commentaires (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    article_id INTEGER NOT NULL REFERENCES articles(id),
    contenu    TEXT NOT NULL
);
