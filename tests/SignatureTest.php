<?php

namespace BirchSeek\Statamic\Tests;

use BirchSeek\Statamic\Webhook\Signature;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SignatureTest extends TestCase
{
    private const SECRET = 'whsec_test';

    private const NOW = 1800000000;

    private const BODY = '{"event":"ping"}';

    /**
     * @return iterable<array{string, bool}>
     */
    public static function headers(): iterable
    {
        $valid = self::sign(self::NOW);

        yield 'valid' => ['t='.self::NOW.",v1=$valid", true];
        yield 'one of two signatures' => ['t='.self::NOW.",v1=00,v1=$valid", true];
        yield 'five minutes old' => ['t='.(self::NOW - 300).',v1='.self::sign(self::NOW - 300), true];
        yield 'older' => ['t='.(self::NOW - 301).',v1='.self::sign(self::NOW - 301), false];
        yield 'from the future' => ['t='.(self::NOW + 301).',v1='.self::sign(self::NOW + 301), false];
        yield 'other time' => ['t='.(self::NOW - 1).",v1=$valid", false];
        yield 'other version' => ['t='.self::NOW.",v0=$valid", false];
        yield 'no time' => ["v1=$valid", false];
        yield 'no value' => ['t,v1', false];
        yield 'empty' => ['', false];
    }

    #[DataProvider('headers')]
    public function test_header(string $header, bool $expected): void
    {
        self::assertSame($expected, Signature::isValid($header, self::BODY, self::SECRET, self::NOW));
    }

    public function test_another_body_is_refused(): void
    {
        $header = 't='.self::NOW.',v1='.self::sign(self::NOW);

        self::assertFalse(Signature::isValid($header, self::BODY.' ', self::SECRET, self::NOW));
    }

    public function test_no_saved_secret_refuses_each_request(): void
    {
        $header = 't='.self::NOW.',v1='.hash_hmac('sha256', self::NOW.'.'.self::BODY, '');

        self::assertFalse(Signature::isValid($header, self::BODY, '', self::NOW));
    }

    private static function sign(int $time): string
    {
        return hash_hmac('sha256', $time.'.'.self::BODY, self::SECRET);
    }
}
