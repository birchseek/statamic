<?php

namespace BirchSeek\Statamic\Tests;

use BirchSeek\Statamic\Media\ImageLibrary;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ImageLibraryTest extends TestCase
{
    /**
     * @return iterable<array{string, bool}>
     */
    public static function urls(): iterable
    {
        yield ['https://api.birchseek.com/m/a.webp', true];
        yield ['http://api.birchseek.com/m/a.webp', false];
        yield ['https://api.birchseek.com:8443/m/a.webp', false];
        yield ['https://user@api.birchseek.com/m/a.webp', false];
        yield ['https://api.birchseek.com@example.com/a.webp', false];
        yield ['https://api.birchseek.com.example.com/a.webp', false];
        yield ['https://169.254.169.254/', false];
        yield ['file:///etc/passwd', false];
        yield ['', false];
    }

    #[DataProvider('urls')]
    public function test_allows_the_birch_seek_host_only(string $url, bool $expected): void
    {
        self::assertSame($expected, ImageLibrary::isAllowed($url));
    }
}
