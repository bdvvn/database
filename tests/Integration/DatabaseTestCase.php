<?php

declare(strict_types=1);

namespace Bdvvn\Database\Tests\Integration;

use Bdvvn\Database\Connection;
use PHPUnit\Framework\TestCase;

/**
 * Base des tests d'intégration : monte une base SQLite *en mémoire*, y charge le
 * schéma de tests/fixtures/schema.sql puis un jeu de données stable.
 *
 * Le « :memory: » garantit une base fraîche et isolée par test (pas de fichier
 * partagé, pas d'état rémanent). On reste sur un vrai moteur SQLite, donc le SQL
 * généré est réellement exécuté — pas seulement assemblé en chaîne.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected Connection $db;

    protected function setUp(): void
    {
        $this->db = Connection::sqlite(':memory:');

        $this->loadSchema();
        $this->seed();
    }

    private function loadSchema(): void
    {
        $sql = file_get_contents(__DIR__ . '/../fixtures/schema.sql');
        self::assertIsString($sql);

        $this->db->pdo()->exec($sql);
    }

    private function seed(): void
    {
        $this->db->from('auteurs')->insert(['id' => 1, 'nom' => 'Alice', 'email' => 'alice@example.com']);
        $this->db->from('auteurs')->insert(['id' => 2, 'nom' => 'Bob', 'email' => 'bob@example.com']);
        $this->db->from('auteurs')->insert(['id' => 3, 'nom' => 'Carol', 'email' => 'carol@example.com']);

        $articles = [
            ['id' => 1, 'auteur_id' => 1, 'titre' => 'PHP 8.5',    'slug' => 'php-85',    'corps' => 'Texte', 'publie' => 1, 'vues' => 150, 'publie_le' => '2026-01-10', 'supprime_le' => null],
            ['id' => 2, 'auteur_id' => 1, 'titre' => 'SOLID',      'slug' => 'solid',     'corps' => 'Texte', 'publie' => 1, 'vues' => 300, 'publie_le' => '2026-02-01', 'supprime_le' => null],
            ['id' => 3, 'auteur_id' => 2, 'titre' => 'Brouillon',  'slug' => 'brouillon', 'corps' => null,    'publie' => 0, 'vues' => 0,   'publie_le' => null,         'supprime_le' => null],
            ['id' => 4, 'auteur_id' => 2, 'titre' => 'Archive',    'slug' => 'archive',   'corps' => 'Texte', 'publie' => 1, 'vues' => 50,  'publie_le' => '2025-12-01', 'supprime_le' => '2026-03-01'],
            ['id' => 5, 'auteur_id' => 3, 'titre' => 'SQLite',     'slug' => 'sqlite',    'corps' => 'Texte', 'publie' => 1, 'vues' => 200, 'publie_le' => '2026-02-15', 'supprime_le' => null],
        ];
        foreach ($articles as $article) {
            $this->db->from('articles')->insert($article);
        }

        $this->db->from('commentaires')->insert(['id' => 1, 'article_id' => 1, 'contenu' => 'Super article']);
        $this->db->from('commentaires')->insert(['id' => 2, 'article_id' => 1, 'contenu' => 'Merci']);
        $this->db->from('commentaires')->insert(['id' => 3, 'article_id' => 2, 'contenu' => 'Top']);
    }
}
