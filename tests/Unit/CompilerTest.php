<?php

declare(strict_types=1);

namespace Bdvvn\Database\Tests\Unit;

use Bdvvn\Database\Adapter\SqliteAdapter;
use Bdvvn\Database\Query\Compiler;
use Bdvvn\Database\Query\QueryState;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Compiler::class)]
final class CompilerTest extends TestCase
{
    private Compiler $compiler;

    protected function setUp(): void
    {
        $this->compiler = new Compiler(new SqliteAdapter());
    }

    public function test_compile_select_star(): void
    {
        $query = $this->compiler->compileSelect(new QueryState('articles'));

        self::assertSame('SELECT * FROM `articles`', $query->sql);
        self::assertSame([], $query->bindings);
    }

    public function test_compile_select_with_alias(): void
    {
        $query = $this->compiler->compileSelect(new QueryState('articles', 'a'));

        self::assertSame('SELECT * FROM `articles` AS `a`', $query->sql);
    }

    public function test_compile_select_with_wheres_keeps_binding_order(): void
    {
        $state = (new QueryState('articles'))
            ->withAddedWhere('AND', '`publie` = ?', [1])
            ->withAddedWhere('OR', '`vues` > ?', [100]);

        $query = $this->compiler->compileSelect($state);

        self::assertSame('SELECT * FROM `articles` WHERE `publie` = ? OR `vues` > ?', $query->sql);
        self::assertSame([1, 100], $query->bindings);
    }

    public function test_compile_select_collects_raw_bindings_in_clause_order(): void
    {
        // selectRaw → join → where → groupBy → having → orderBy : l'ordre des
        // bindings doit suivre exactement l'ordre des clauses dans le SQL.
        $state = (new QueryState('articles'))
            ->withAddedSelects(['(vues * ?) AS pondere'], [2])
            ->withAddedJoin('JOIN auteurs ON auteurs.id = articles.auteur_id AND auteurs.actif = ?', [1])
            ->withAddedWhere('AND', '`publie` = ?', [true])
            ->withAddedGroups(['DATE(publie_le, ?)'], ['start of month'])
            ->withAddedHaving('AND', 'COUNT(*) > ?', [3])
            ->withAddedOrder('vues * ? DESC', [10]);

        $query = $this->compiler->compileSelect($state);

        self::assertSame([2, 1, true, 'start of month', 3, 10], $query->bindings);
    }

    public function test_compile_count_simple_keeps_only_join_and_where_bindings(): void
    {
        // Les colonnes (et leurs bindings selectRaw) disparaissent derrière COUNT(*) :
        // ne restent que les bindings réellement présents dans le SQL.
        $state = (new QueryState('articles'))
            ->withAddedSelects(['(vues * ?) AS pondere'], [99])
            ->withAddedWhere('AND', '`publie` = ?', [true]);

        $query = $this->compiler->compileCount($state);

        self::assertSame([true], $query->bindings);
    }

    public function test_compile_select_force_limit(): void
    {
        $query = $this->compiler->compileSelect(new QueryState('articles'), forceLimit: 1);

        self::assertSame('SELECT * FROM `articles` LIMIT 1', $query->sql);
    }

    public function test_compile_count_simple(): void
    {
        $query = $this->compiler->compileCount(new QueryState('articles'));

        self::assertSame('SELECT COUNT(*) FROM `articles`', $query->sql);
    }

    public function test_compile_count_with_group_by_wraps_subquery(): void
    {
        $state = (new QueryState('articles'))->withAddedGroups(['`auteur_id`']);

        $query = $this->compiler->compileCount($state);

        self::assertSame(
            'SELECT COUNT(*) FROM (SELECT 1 FROM `articles` GROUP BY `auteur_id`) AS _count_sub',
            $query->sql,
        );
    }

    public function test_compile_exists(): void
    {
        $query = $this->compiler->compileExists(new QueryState('articles'));

        self::assertSame('SELECT 1 FROM `articles` LIMIT 1', $query->sql);
    }

    public function test_compile_insert(): void
    {
        $query = $this->compiler->compileInsert(new QueryState('articles'), ['titre' => 'X', 'vues' => 0]);

        self::assertSame('INSERT INTO `articles` (`titre`, `vues`) VALUES (?, ?)', $query->sql);
        self::assertSame(['X', 0], $query->bindings);
    }

    public function test_compile_update_prepends_set_bindings(): void
    {
        $state = (new QueryState('articles'))->withAddedWhere('AND', '`id` = ?', [7]);

        $query = $this->compiler->compileUpdate($state, ['titre' => 'X']);

        self::assertSame('UPDATE `articles` SET `titre` = ? WHERE `id` = ?', $query->sql);
        self::assertSame(['X', 7], $query->bindings);
    }

    public function test_compile_delete(): void
    {
        $state = (new QueryState('articles'))->withAddedWhere('AND', '`id` = ?', [7]);

        $query = $this->compiler->compileDelete($state);

        self::assertSame('DELETE FROM `articles` WHERE `id` = ?', $query->sql);
        self::assertSame([7], $query->bindings);
    }

    public function test_quote_qualified_handles_dotted_names(): void
    {
        self::assertSame('`articles`.`titre`', $this->compiler->quoteQualified('articles.titre'));
    }
}
