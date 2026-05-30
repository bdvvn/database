<?php

declare(strict_types=1);

namespace Bdvvn\Database\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversNothing;

#[CoversNothing]
final class AliasTest extends DatabaseTestCase
{
    public function test_alias_appears_in_sql(): void
    {
        $sql = $this->db->from('articles', 'a')->select('a.titre')->toSql();

        self::assertStringContainsString('FROM `articles` AS `a`', $sql);
    }

    public function test_alias_qualified_columns_run(): void
    {
        $rows = $this->db->from('articles', 'a')
            ->select('a.titre', 'a.vues')
            ->where('a.publie', '=', 1)
            ->orderBy('a.vues', 'DESC')
            ->limit(1)
            ->findAll();

        self::assertCount(1, $rows);
        self::assertSame('SOLID', $rows[0]['titre']);
    }

    public function test_alias_works_with_joins(): void
    {
        $row = $this->db->from('articles', 'a')
            ->select('a.titre', 'auteurs.nom')
            ->join('auteurs', 'auteurs.id', '=', 'a.auteur_id')
            ->where('a.id', '=', 2)
            ->find();

        self::assertIsArray($row);
        self::assertSame('Alice', $row['nom']);
    }

    public function test_invalid_alias_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db->from('articles', 'a.b'); // un alias doit être un identifiant simple
    }

    public function test_alias_rejected_on_update(): void
    {
        $this->expectException(\LogicException::class);

        $this->db->from('articles', 'a')->where('a.id', '=', 1)->update(['publie' => 0]);
    }

    public function test_alias_rejected_on_delete(): void
    {
        $this->expectException(\LogicException::class);

        $this->db->from('commentaires', 'c')->where('c.id', '=', 1)->delete();
    }
}
