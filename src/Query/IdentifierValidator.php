<?php

declare(strict_types=1);

namespace Bdvvn\Database\Query;

/**
 * Valide les identifiants SQL fournis par l'appelant.
 *
 * Sans cette barrière, n'importe quel `select($_GET['col'])` deviendrait une
 * injection : les identifiants ne peuvent pas être bindés en paramètres PDO.
 */
final class IdentifierValidator
{
    private const string QUALIFIED_RE = '/^[a-zA-Z_][a-zA-Z0-9_]*(\.[a-zA-Z_][a-zA-Z0-9_]*)*$/D';

    private const string SIMPLE_RE = '/^[a-zA-Z_][a-zA-Z0-9_]*$/D';

    /**
     * Borne par segment : aucun SGBD supporté n'accepte d'identifiant plus long
     * (MySQL 64, PostgreSQL 63). Coupe court à toute entrée pathologique.
     */
    private const int MAX_SEGMENT_LENGTH = 64;

    /**
     * Accepte un identifiant éventuellement qualifié (ex. `users.id`, `schema.users.id`).
     */
    public function assertQualified(string $name): void
    {
        if (preg_match(self::QUALIFIED_RE, $name) !== 1 || !$this->segmentsWithinLimit($name)) {
            throw new \InvalidArgumentException('Nom de colonne/table invalide : ' . substr($name, 0, 64));
        }
    }

    /**
     * Variante liste de {@see self::assertQualified()} : valide chaque identifiant fourni.
     *
     * @param array<string> $names
     */
    public function assertAllQualified(array $names): void
    {
        foreach ($names as $name) {
            $this->assertQualified($name);
        }
    }

    /**
     * Refuse les identifiants qualifiés (ex. cas des colonnes d'un INSERT).
     */
    public function assertSimple(int|string $name): void
    {
        if (!is_string($name) || preg_match(self::SIMPLE_RE, $name) !== 1 || strlen($name) > self::MAX_SEGMENT_LENGTH) {
            throw new \InvalidArgumentException('Nom de colonne invalide (non qualifié attendu) : ' . substr((string) $name, 0, 64));
        }
    }

    private function segmentsWithinLimit(string $name): bool
    {
        foreach (explode('.', $name) as $segment) {
            if (strlen($segment) > self::MAX_SEGMENT_LENGTH) {
                return false;
            }
        }

        return true;
    }
}
