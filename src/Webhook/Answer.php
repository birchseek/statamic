<?php

namespace BirchSeek\Statamic\Webhook;

final readonly class Answer
{
    /**
     * @param  array<string, mixed>  $body
     */
    private function __construct(public int $status, public array $body) {}

    /**
     * @param  array<string, mixed>  $body
     */
    public static function ok(array $body): self
    {
        return new self(200, ['ok' => true] + $body);
    }

    public static function error(int $status, string $message): self
    {
        return new self($status, ['ok' => false, 'error' => $message]);
    }
}
