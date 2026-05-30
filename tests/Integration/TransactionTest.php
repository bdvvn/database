<?php

declare(strict_types=1);

namespace Bdvvn\Database\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversNothing;

#[CoversNothing]
final class TransactionTest extends DatabaseTestCase
{
    public function test_transaction_commits_on_success(): void
    {
        $result = $this->db->transaction(function ($db): string {
            $db->from('auteurs')->insert(['nom' => 'Dave', 'email' => 'dave@example.com']);

            return 'ok';
        });

        self::assertSame('ok', $result);
        self::assertSame(4, $this->db->from('auteurs')->count());
    }

    public function test_transaction_rolls_back_on_exception(): void
    {
        try {
            $this->db->transaction(function ($db): void {
                $db->from('auteurs')->insert(['nom' => 'Dave', 'email' => 'dave@example.com']);

                throw new \RuntimeException('boom');
            });
            self::fail('Exception attendue.');
        } catch (\RuntimeException $e) {
            self::assertSame('boom', $e->getMessage());
        }

        // Le ROLLBACK a annulé l'insert.
        self::assertSame(3, $this->db->from('auteurs')->count());
        self::assertFalse($this->db->inTransaction());
    }

    public function test_transaction_is_reentrant(): void
    {
        $this->db->transaction(function ($db): void {
            $db->from('auteurs')->insert(['nom' => 'Dave', 'email' => 'dave@example.com']);

            // Transaction imbriquée : s'exécute dans la transaction externe.
            $db->transaction(function ($inner): void {
                $inner->from('auteurs')->insert(['nom' => 'Eve', 'email' => 'eve@example.com']);
            });
        });

        self::assertSame(5, $this->db->from('auteurs')->count());
    }

    public function test_manual_transaction_methods(): void
    {
        $this->db->beginTransaction();
        self::assertTrue($this->db->inTransaction());

        $this->db->from('auteurs')->insert(['nom' => 'Dave', 'email' => 'dave@example.com']);
        $this->db->rollBack();

        self::assertFalse($this->db->inTransaction());
        self::assertSame(3, $this->db->from('auteurs')->count());
    }
}
