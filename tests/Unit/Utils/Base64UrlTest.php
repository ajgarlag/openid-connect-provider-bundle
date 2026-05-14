<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\Tests\Unit\Utils;

use Ajgarlag\Bundle\OpenIDConnectProviderBundle\Utils\Base64Url;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class Base64UrlTest extends TestCase
{
    #[DataProvider('provideValues')]
    public function testEncodeAndDecode(string $value, string $encoded): void
    {
        $this->assertSame($encoded, Base64Url::encode($value));
        $this->assertSame($value, Base64Url::decode($encoded));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideValues(): iterable
    {
        yield 'empty' => ['', ''];
        yield 'URL unsafe characters' => ["\xfb\xff", '-_8'];
        yield 'padding removed' => ['f', 'Zg'];
    }

    #[DataProvider('provideInvalidValues')]
    public function testDecodeRejectsInvalidValues(string $value): void
    {
        $this->expectException(\UnexpectedValueException::class);

        Base64Url::decode($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideInvalidValues(): iterable
    {
        yield 'padding' => ['Zg='];
        yield 'invalid character' => ['Zg!'];
        yield 'invalid length' => ['A'];
    }
}
