<?php

declare(strict_types=1);

namespace Bdvvn\Database\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversNothing;

#[CoversNothing]
final class QueryBuilderWriteTest extends DatabaseTestCase
{
    public function test_insert_and_last_insert_id(): void
    {
        $ok = $this->db->from('auteurs')->insert(['nom' => 'Dave', 'email' => 'dave@example.com']);

        self::assertTrue($ok);
        self::assertSame('4', $this->db->from('auteurs')->lastInsertId());
    }

    public function test_last_insert_id_rejects_invalid_sequence_name(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db->from('auteurs')->lastInsertId('auteurs_id_seq;DROP');
    }

    public function test_insert_rejects_empty_data(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->db->from('auteurs')->insert([]);
    }

    public function test_update_returns_affected_rows(): void
    {
        $affected = $this->db->from('articles')->where('auteur_id', '=', 1)->update(['publie' => 0]);

        self::assertSame(2, $affected);
        self::assertSame(2, $this->db->from('articles')->where('publie', '=', 1)->count());
    }

    public function test_update_without_where_throws(): void
    {
        $this->expectException(\LogicException::class);

        $this->db->from('articles')->update(['publie' => 0]);
    }

    public function test_update_without_where_allowed_explicitly(): void
    {
        $affected = $this->db->from('articles')->update(['publie' => 1], allowEmptyWhere: true);

        self::assertSame(5, $affected);
    }

    public function test_update_rejects_unsupported_clauses(): void
    {
        $this->expectException(\LogicException::class);

        $this->db->from('articles')->where('id', '=', 1)->orderBy('id')->update(['publie' => 0]);
    }

    public function test_delete_returns_affected_rows(): void
    {
        $affected = $this->db->from('commentaires')->where('article_id', '=', 1)->delete();

        self::assertSame(2, $affected);
        self::assertSame(1, $this->db->from('commentaires')->count());
    }

    public function test_delete_without_where_throws(): void
    {
        $this->expectException(\LogicException::class);

        $this->db->from('commentaires')->delete();
    }

    public function test_delete_all_allowed_explicitly(): void
    {
        $affected = $this->db->from('commentaires')->delete(allowEmptyWhere: true);

        self::assertSame(3, $affected);
        self::assertSame(0, $this->db->from('commentaires')->count());
    }
}
