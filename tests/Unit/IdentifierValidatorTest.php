<?php

declare(strict_types=1);

namespace Bdvvn\Database\Tests\Unit;

use Bdvvn\Database\Query\IdentifierValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(IdentifierValidator::class)]
final class IdentifierValidatorTest extends TestCase
{
    private IdentifierValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new IdentifierValidator();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function validQualifiedProvider(): iterable
    {
        yield 'simple'           => ['id'];
        yield 'underscore'       => ['_col'];
        yield 'qualified'        => ['articles.titre'];
        yield 'doubly qualified' => ['schema.articles.titre'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidQualifiedProvider(): iterable
    {
        yield 'empty'        => [''];
        yield 'space'        => ['a b'];
        yield 'injection'    => ['id; DROP TABLE x'];
        yield 'leading digit' => ['1col'];
        yield 'star'         => ['*'];
        yield 'trailing dot' => ['articles.'];
        yield 'oversized segment'           => [str_repeat('a', 65)];
        yield 'oversized qualified segment' => ['articles.' . str_repeat('a', 65)];
    }

    public function test_assert_simple_rejects_oversized_name(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->validator->assertSimple(str_repeat('a', 65));
    }

    public function test_assert_qualified_accepts_max_length_segment(): void
    {
        $this->validator->assertQualified(str_repeat('a', 64));

        $this->expectNotToPerformAssertions();
    }

    #[DataProvider('validQualifiedProvider')]
    public function test_assert_qualified_accepts_valid(string $name): void
    {
        $this->validator->assertQualified($name);

        $this->expectNotToPerformAssertions();
    }

    #[DataProvider('invalidQualifiedProvider')]
    public function test_assert_qualified_rejects_invalid(string $name): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->validator->assertQualified($name);
    }

    public function test_assert_all_qualified(): void
    {
        $this->validator->assertAllQualified(['id', 'articles.titre']);

        $this->expectNotToPerformAssertions();
    }

    public function test_assert_all_qualified_rejects_one_invalid(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->validator->assertAllQualified(['id', 'bad col']);
    }

    public function test_assert_simple_rejects_qualified_name(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->validator->assertSimple('articles.titre');
    }

    public function test_assert_simple_accepts_simple_name(): void
    {
        $this->validator->assertSimple('titre');

        $this->expectNotToPerformAssertions();
    }
}
