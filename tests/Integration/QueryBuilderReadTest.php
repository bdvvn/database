<?php

declare(strict_types=1);

namespace Bdvvn\Database\Tests\Integration;

use Bdvvn\Database\Connection;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversNothing]
final class QueryBuilderReadTest extends DatabaseTestCase
{
    /**
     * @return iterable<string, array{callable(Connection): mixed}>
     */
    public static function rawMethodProvider(): iterable
    {
        yield 'selectRaw' => [static fn (Connection $db): mixed => $db->from('articles')->selectRaw(' ')];
        yield 'joinRaw' => [static fn (Connection $db): mixed => $db->from('articles')->joinRaw(' ')];
        yield 'whereRaw' => [static fn (Connection $db): mixed => $db->from('articles')->whereRaw(' ')];
        yield 'orWhereRaw' => [static fn (Connection $db): mixed => $db->from('articles')->orWhereRaw(' ')];
        yield 'groupByRaw' => [static fn (Connection $db): mixed => $db->from('articles')->groupByRaw(' ')];
        yield 'havingRaw' => [static fn (Connection $db): mixed => $db->from('articles')->havingRaw(' ')];
        yield 'orderByRaw' => [static fn (Connection $db): mixed => $db->from('articles')->orderByRaw(' ')];
    }

    /**
     * @param callable(Connection): mixed $call
     */
    #[DataProvider('rawMethodProvider')]
    public function test_raw_methods_reject_empty_fragments(callable $call): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $call($this->db);
    }

    public function test_raw_methods_reject_null_bytes(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db->from('articles')->whereRaw("id = ?\0", [1]);
    }

    public function test_find_returns_first_matching_row(): void
    {
        $row = $this->db->from('articles')->where('slug', '=', 'solid')->find();

        self::assertIsArray($row);
        self::assertSame('SOLID', $row['titre']);
    }

    public function test_find_returns_null_when_no_match(): void
    {
        self::assertNull($this->db->from('articles')->where('slug', '=', 'inexistant')->find());
    }

    public function test_find_short_circuits_on_limit_zero(): void
    {
        self::assertNull($this->db->from('articles')->limit(0)->find());
    }

    public function test_find_all_returns_every_row(): void
    {
        self::assertCount(5, $this->db->from('articles')->findAll());
    }

    public function test_select_restricts_columns(): void
    {
        $row = $this->db->from('articles')->select('titre', 'slug')->where('id', '=', 1)->find();

        self::assertIsArray($row);
        self::assertSame(['titre', 'slug'], array_keys($row));
    }

    public function test_add_select_appends_columns(): void
    {
        $row = $this->db->from('articles')->select('titre')->addSelect('slug')->where('id', '=', 1)->find();

        self::assertIsArray($row);
        self::assertSame(['titre', 'slug'], array_keys($row));
    }

    public function test_select_raw_expression(): void
    {
        $row = $this->db->from('articles')->selectRaw('COUNT(*) AS total')->find();

        self::assertIsArray($row);
        self::assertSame(5, (int) $row['total']);
    }

    public function test_where_and_or_where(): void
    {
        $rows = $this->db->from('articles')
            ->where('slug', '=', 'php-85')
            ->orWhere('slug', '=', 'solid')
            ->findAll();

        self::assertCount(2, $rows);
    }

    public function test_where_like(): void
    {
        $rows = $this->db->from('articles')->where('titre', 'LIKE', 'S%')->findAll();

        self::assertCount(2, $rows); // SOLID, SQLite
    }

    public function test_where_null_and_not_null(): void
    {
        self::assertCount(4, $this->db->from('articles')->whereNull('supprime_le')->findAll());
        self::assertCount(4, $this->db->from('articles')->whereNotNull('publie_le')->findAll());
    }

    public function test_where_in(): void
    {
        $rows = $this->db->from('articles')->whereIn('auteur_id', [1, 3])->findAll();

        self::assertCount(3, $rows); // 2 d'Alice + 1 de Carol
    }

    public function test_where_in_empty_matches_nothing(): void
    {
        self::assertCount(0, $this->db->from('articles')->whereIn('id', [])->findAll());
    }

    public function test_where_not_in_empty_matches_everything(): void
    {
        self::assertCount(5, $this->db->from('articles')->whereNotIn('id', [])->findAll());
    }

    public function test_where_between(): void
    {
        $rows = $this->db->from('articles')->whereBetween('vues', 100, 250)->findAll();

        self::assertCount(2, $rows); // 150 et 200
    }

    public function test_where_raw_with_bindings(): void
    {
        $rows = $this->db->from('articles')->whereRaw('vues > ?', [100])->findAll();

        self::assertCount(3, $rows); // 150, 300, 200
    }

    public function test_select_raw_with_bindings_is_parameterised(): void
    {
        // La valeur transite par un binding (?), jamais interpolée dans le SQL brut.
        $row = $this->db->from('articles')
            ->selectRaw('vues * ? AS pondere', [2])
            ->where('id', '=', 1)
            ->find();

        self::assertIsArray($row);
        self::assertSame(300, (int) $row['pondere']); // 150 * 2
    }

    public function test_order_by_raw_with_bindings_is_parameterised(): void
    {
        $rows = $this->db->from('articles')
            ->whereNotNull('publie_le')
            ->orderByRaw('ABS(vues - ?) ASC', [200])
            ->limit(1)
            ->findAll();

        self::assertCount(1, $rows);
        self::assertSame(200, (int) $rows[0]['vues']); // le plus proche de 200
    }

    public function test_rejects_value_null_in_where(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db->from('articles')->where('supprime_le', '=', null);
    }

    public function test_join(): void
    {
        $rows = $this->db->from('articles')
            ->select('articles.titre', 'auteurs.nom')
            ->join('auteurs', 'auteurs.id', '=', 'articles.auteur_id')
            ->where('articles.id', '=', 1)
            ->find();

        self::assertIsArray($rows);
        self::assertSame('Alice', $rows['nom']);
    }

    public function test_group_by_having(): void
    {
        $rows = $this->db->from('articles')
            ->select('auteur_id')
            ->groupBy('auteur_id')
            ->havingRaw('COUNT(*) > ?', [1])
            ->findAll();

        self::assertCount(2, $rows); // Alice (2 articles) et Bob (2 articles)
    }

    public function test_having_on_validated_column(): void
    {
        $rows = $this->db->from('articles')
            ->select('auteur_id')
            ->groupBy('auteur_id')
            ->having('auteur_id', '>', 1)
            ->findAll();

        self::assertCount(2, $rows); // auteurs 2 et 3
    }

    public function test_order_by_limit_offset(): void
    {
        $rows = $this->db->from('articles')
            ->select('vues')
            ->orderBy('vues', 'DESC')
            ->limit(2)
            ->offset(1)
            ->findAll();

        self::assertSame([200, 150], array_map(static fn (array $r): int => (int) $r['vues'], $rows));
    }

    public function test_count(): void
    {
        self::assertSame(4, $this->db->from('articles')->where('publie', '=', 1)->count());
    }

    public function test_count_with_group_by_uses_subquery(): void
    {
        // 3 auteurs distincts ayant au moins un article → 3 groupes.
        $count = $this->db->from('articles')->groupBy('auteur_id')->count();

        self::assertSame(3, $count);
    }

    public function test_exists(): void
    {
        self::assertTrue($this->db->from('articles')->where('slug', '=', 'solid')->exists());
        self::assertFalse($this->db->from('articles')->where('slug', '=', 'nope')->exists());
    }

    public function test_exists_short_circuits_on_limit_zero(): void
    {
        self::assertFalse($this->db->from('articles')->limit(0)->exists());
    }

    public function test_builder_is_immutable(): void
    {
        $base = $this->db->from('articles')->where('publie', '=', 1);

        $base->limit(1)->findAll();

        // L'appel ci-dessus ne doit pas avoir muté $base.
        self::assertCount(4, $base->findAll());
    }
}
